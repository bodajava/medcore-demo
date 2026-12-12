<?php

declare(strict_types=1);

namespace App\Services\MedicationImport;

use App\Enums\MedicationDuplicatePolicy;
use App\Enums\MedicationImportMode;

/**
 * Decides what happens to each row: insert, update, skip or error.
 *
 * Classification is chunk-local: it receives (a) the rows of the current
 * chunk, (b) catalog rows already identified by fingerprint, (c) owners of
 * the chunk's identifiers, and (d) the import mode/policy. It never issues
 * per-row queries.
 */
class MedicationImportClassifier
{
    /**
     * @param  list<array{row_number: int, fingerprint: string, row: array<string, mixed>}>  $rows
     * @param  array<string, array{id: int, gtin: string, barcode: string, source_code: string, registration_number: string, sku: string}>  $existingByFingerprint
     * @param  array<string, string>  $identifierOwners  identifier value => fingerprint
     * @return array{actions: array<int, array{action: string, code: string|null, message: string|null}>, identifiers: array<string, string>}
     */
    public function classify(
        array $rows,
        array $existingByFingerprint,
        array $identifierOwners,
        MedicationImportMode $mode,
        MedicationDuplicatePolicy $duplicatePolicy,
    ): array {
        $actions = [];
        $identifiers = [];

        $seenFingerprints = [];
        $claimedIdentifiers = [];

        foreach ($rows as $index => $entry) {
            $rowNumber = $entry['row_number'];
            $fingerprint = $entry['fingerprint'];
            $row = $entry['row'];

            $rowIdentifiers = $this->rowIdentifiers($row);

            $isInFileDuplicate = isset($seenFingerprints[$fingerprint]);
            $conflict = $this->firstIdentifierConflict($rowIdentifiers, $claimedIdentifiers, $identifierOwners, $fingerprint);

            $isExisting = isset($existingByFingerprint[$fingerprint]);

            // In-file duplicates: a later occurrence of an already-seen
            // fingerprint within the same file.
            if ($isInFileDuplicate) {
                if ($duplicatePolicy === MedicationDuplicatePolicy::Update) {
                    $actions[$index] = $this->result('update', 'DUPLICATE_UPDATED', 'Duplicate row updated with latest values.');
                    $identifiers[$fingerprint] = $rowIdentifiers;
                } elseif ($duplicatePolicy === MedicationDuplicatePolicy::Reject) {
                    $actions[$index] = $this->result('error', 'DUPLICATE_REJECTED', 'Duplicate row within the same file.');
                } else {
                    $actions[$index] = $this->result('skip', 'DUPLICATE_SKIPPED', 'Duplicate row within the same file.');
                }

                continue;
            }

            // Identifier conflicts: an identifier is claimed by a different
            // catalog row (or a different in-file row). Can never be applied.
            if ($conflict !== null) {
                if ($duplicatePolicy === MedicationDuplicatePolicy::Reject) {
                    $actions[$index] = $this->result('error', 'IDENTIFIER_CONFLICT', "Identifier '{$conflict}' is already used by another catalog item.");
                } else {
                    $actions[$index] = $this->result('skip', 'IDENTIFIER_CONFLICT', "Identifier '{$conflict}' is already used by another catalog item.");
                }

                continue;
            }

            $effectiveMode = $this->resolveMode($mode, $isExisting);

            $action = match ($effectiveMode) {
                'insert' => 'insert',
                'update' => 'update',
                'skip' => $this->skipReason($isExisting),
            };

            if ($action === 'skip') {
                $actions[$index] = $this->result('skip', $isExisting ? 'MODE_INSERT_ONLY' : 'MODE_UPDATE_ONLY', null);

                continue;
            }

            $actions[$index] = $this->result($action, null, null);
            $seenFingerprints[$fingerprint] = true;
            $identifiers[$fingerprint] = $rowIdentifiers;

            foreach ($rowIdentifiers as $identifier) {
                $claimedIdentifiers[$identifier] = $fingerprint;
            }
        }

        return ['actions' => $actions, 'identifiers' => $identifiers];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function rowIdentifiers(array $row): array
    {
        $identifiers = [];

        foreach (['gtin', 'barcode', 'source_code', 'registration_number', 'sku'] as $field) {
            $value = trim((string) ($row[$field] ?? ''));
            if ($value !== '') {
                $identifiers[] = $field.':'.$value;
            }
        }

        return $identifiers;
    }

    /**
     * @param  list<string>  $rowIdentifiers
     * @param  array<string, string>  $claimedInFile
     * @param  array<string, string>  $owners
     * @return string|null the conflicting raw identifier value
     */
    private function firstIdentifierConflict(array $rowIdentifiers, array $claimedInFile, array $owners, string $fingerprint): ?string
    {
        foreach ($rowIdentifiers as $identifier) {
            if (isset($claimedInFile[$identifier])) {
                return $identifier;
            }

            if (isset($owners[$identifier]) && $owners[$identifier] !== $fingerprint) {
                return $identifier;
            }
        }

        return null;
    }

    private function resolveMode(MedicationImportMode $mode, bool $isExisting): string
    {
        return match ($mode) {
            MedicationImportMode::Insert => $isExisting ? 'skip' : 'insert',
            MedicationImportMode::Update => $isExisting ? 'update' : 'skip',
            MedicationImportMode::Upsert => $isExisting ? 'update' : 'insert',
        };
    }

    private function skipReason(bool $isExisting): string
    {
        return $isExisting ? 'MODE_INSERT_ONLY' : 'MODE_UPDATE_ONLY';
    }

    /**
     * @return array{action: string, code: string|null, message: string|null}
     */
    private function result(string $action, ?string $code, ?string $message): array
    {
        return ['action' => $action, 'code' => $code, 'message' => $message];
    }
}
