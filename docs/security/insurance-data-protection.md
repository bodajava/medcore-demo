# Insurance Data Protection

## Policy

Payer identifiers — member numbers, policy numbers, group numbers, and
pre-authorization authorization numbers — are **sensitive personal data**.
They must never be:

- printed in full in any log,
- returned in full by any API response,
- exposed in list views or exports,
- included in audit metadata,
- included in E2E evidence output.

The system enforces this at four layers: encryption, masking, audit
scrubbing, and test hygiene.

## 1. Encryption at rest

`patient_insurance_policies.member_number / policy_number / group_number`
and `insurance_pre_authorizations.authorization_number` use the Laravel
`encrypted` cast (AES-256-CBC with the application key; ciphertext in `text`
columns).

```php
// backend/app/Models/PatientInsurancePolicy.php
'member_number' => 'encrypted',
'policy_number' => 'encrypted',
'group_number' => 'encrypted',
```

The database therefore never holds plaintext identifiers.

## 2. Masking at the API boundary

- `PatientPolicyResource` returns `masked_member_number`,
  `masked_policy_number`, `masked_group_number` — every character replaced
  with `*` except the last four (`SensitiveData::maskIdentifier`), and
  values ≤ 4 chars become `****`. The raw attributes are never serialized.
- `PreAuthorizationResource` returns `masked_authorization_number`.
- The claim resource exposes no payer identifiers at all (only uuids/names).

```php
// backend/app/Support/SensitiveData.php
public static function maskIdentifier(?string $value): ?string
{
    if ($value === null || $value === '') return null;
    if (mb_strlen($value) <= 4) return '****';
    return str_repeat('*', mb_strlen($value) - 4).mb_substr($value, -4);
}
```

## 3. Audit metadata scrubbing

All insurance audit events (`policy.created`, `policy.verified`,
`policy.deactivated`, `eligibility.checked`, `preauth.*`, `claim.*`,
`remittance.*`) record only non-sensitive identifiers:

- uuids and numbers (`claim_number`, `remittance_number`,
  `pre_authorization_number`), plan codes, statuses, amounts;
- **never** `member_number`, `policy_number`, `group_number`, or
  `authorization_number` in full or masked form.

## 4. Logs

- Actions log business events via `AuditService`; there is no code path that
  writes raw policy/payer identifiers to `laravel.log`.
- `ClaimPayloadService` computes checksums over payloads but the payload
  (which may contain masked identifiers only) is never logged.
- E2E/evidence output must print masked values only.

## 5. Verification

Covered by:

- `backend/tests/Feature/InsuranceRevenueCycleTest.php` — resource responses
  assert `masked_member_number`/`masked_policy_number` are the masked forms
  and that raw identifier keys are absent; list endpoints return no full
  identifiers.
- The DB stores ciphertext (`encrypted` cast), so a raw DB dump leaks
  nothing.

## Threat model notes

- **Tenant isolation**: insurance records are company-scoped; every action
  re-validates cross-tenant references (`INSURANCE_CROSS_TENANT_REFERENCE`,
  403). See `docs/security/tenant-isolation.md`.
- **Deferred integrations**: EDI/X12 and clearinghouse transports do not
  exist yet; when added, transport-level identifiers must respect the same
  mask/scrub rules before any external payload is persisted or logged.
