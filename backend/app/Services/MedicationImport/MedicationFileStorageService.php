<?php

declare(strict_types=1);

namespace App\Services\MedicationImport;

use App\Exceptions\Import\MedicationImportFileException;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Object-storage lifecycle for import files: streaming upload (S3/MinIO),
 * SHA-256 checksum computation, local materialization for streaming parsers,
 * and removal. Never reads whole files into memory.
 */
class MedicationFileStorageService
{
    public function __construct(
        private readonly FilesystemManager $filesystem,
    ) {}

    /**
     * Store an uploaded file under a random object key and return
     * [key, sha256, original_name].
     *
     * @return array{key: string, sha256: string, original_name: string, size: int}
     *
     * @throws MedicationImportFileException
     */
    public function storeUploadedFile(UploadedFile $file): array
    {
        $originalName = $file->getClientOriginalName();
        $extension = mb_strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, config('medication_import.allowed_extensions'), true)) {
            throw new MedicationImportFileException(
                'Unsupported file type. Only CSV and XLSX files are allowed.'
            );
        }

        $size = $file->getSize();
        if ($size > (int) config('medication_import.max_file_size')) {
            throw new MedicationImportFileException(
                'File exceeds the maximum allowed size of '.floor((int) config('medication_import.max_file_size') / 1024 / 1024).' MB.'
            );
        }

        $stream = null;
        $uploadStream = null;
        $checksum = null;

        try {
            $path = $file->getRealPath();
            if ($path === false || ! is_file($path)) {
                throw new MedicationImportFileException('Unable to read the uploaded file.');
            }

            $stream = fopen($path, 'rb');
            $checksum = $this->hashStream($stream);
            fclose($stream);
            $stream = null;

            if ($checksum === null) {
                throw new MedicationImportFileException('Unable to read the uploaded file.');
            }

            $key = 'medication-imports/'.date('Y/m/d').'/'.Str::uuid().'.'.$extension;

            $uploadStream = fopen($path, 'rb');
            $this->filesystem->disk($this->disk())->put($key, $uploadStream, [
                'ContentType' => $file->getMimeType() ?: 'application/octet-stream',
            ]);
        } catch (MedicationImportFileException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new MedicationImportFileException(
                'Unable to store the uploaded file: '.$exception->getMessage(),
                previous: $exception,
            );
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            if (is_resource($uploadStream)) {
                fclose($uploadStream);
            }
        }

        return [
            'key' => $key,
            'sha256' => $checksum,
            'original_name' => $originalName,
            'size' => $size,
        ];
    }

    /**
     * Materialize an object into a local temp file suitable for streaming
     * parsers (OpenSpout reads from paths). Returns the temp path; caller
     * must pass it to releaseLocalFile() afterwards.
     *
     * @throws MedicationImportFileException
     */
    public function materialize(string $key): string
    {
        $tempPath = $this->tempPath();

        try {
            $stream = $this->filesystem->disk($this->disk())->readStream($key);
            if (! is_resource($stream)) {
                throw new MedicationImportFileException('Stored file is no longer available.');
            }

            $target = fopen($tempPath, 'wb');
            if ($target === false) {
                fclose($stream);
                throw new MedicationImportFileException('Unable to create a local working copy.');
            }

            stream_copy_to_stream($stream, $target);
            fclose($target);
            fclose($stream);
        } catch (MedicationImportFileException $exception) {
            @unlink($tempPath);
            throw $exception;
        } catch (\Throwable $exception) {
            @unlink($tempPath);
            throw new MedicationImportFileException(
                'Unable to download the stored file: '.$exception->getMessage(),
                previous: $exception,
            );
        }

        return $tempPath;
    }

    public function releaseLocalFile(string $path): void
    {
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function deleteObject(string $key): void
    {
        if ($key === '') {
            return;
        }

        try {
            $this->filesystem->disk($this->disk())->delete($key);
        } catch (\Throwable) {
            // Deletion is best-effort during cleanup.
        }
    }

    public function disk(): string
    {
        return (string) config('medication_import.disk');
    }

    /**
     * Compute a SHA-256 checksum by streaming the file in small chunks.
     */
    public function hashStream($stream): ?string
    {
        if (! is_resource($stream)) {
            return null;
        }

        $context = hash_init('sha256');
        rewind($stream);

        while (! feof($stream)) {
            $chunk = fread($stream, 8192);
            if ($chunk === false) {
                return null;
            }
            hash_update($context, $chunk);
        }

        return hash_final($context);
    }

    private function tempPath(): string
    {
        return tempnam(sys_get_temp_dir(), 'medimp_');
    }
}
