<?php

return [

    /*
    | Disk that stores uploaded import files. Defaults to the S3-compatible
    | object storage (MinIO); tests override this to the local disk so the
    | suite never depends on the development MinIO instance.
    */
    'disk' => env('MEDICATION_IMPORT_DISK', 's3'),

    /*
    | Staging disk for intermediate NDJSON chunk files. Always local and
    | temporary; cleaned up by the cleanup job.
    */
    'staging_disk' => 'local',

    /*
    | Allowed upload extensions and MIME types.
    */
    'allowed_extensions' => ['csv', 'xlsx'],
    'allowed_mimes' => [
        'text/csv',
        'text/plain',
        'application/csv',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/octet-stream',
    ],

    /*
    | Maximum upload size in bytes (200 MB). Chunked multipart uploads are
    | rejected beyond this threshold.
    */
    'max_file_size' => 200 * 1024 * 1024,

    /*
    | XLSX structural limits used to reject zip bombs and pathological
    | workbooks before parsing.
    */
    'xlsx' => [
        'max_sheets' => 5,
        'max_rows' => 1_048_576,
        'max_columns' => 1_024,
        'max_decompressed_bytes' => 1_000 * 1024 * 1024,
    ],

    /*
    | Streaming pass chunk size (rows). Bounded memory: O(chunk) not O(file).
    */
    'chunk_size' => 5000,

    /*
    | Progress polling: mark jobs inactive (stalled) after this many minutes
    | without progress; recovery command picks them up.
    */
    'stale_after_minutes' => 30,

    /*
    | Retention: object storage uploads and local staging are deleted this
    | many days after the job reaches a terminal state.
    */
    'retention_days' => 7,

    /*
    | Limits for report/error pages.
    */
    'error_page_size' => 500,

    /*
    | CSV defaults.
    */
    'csv' => [
        'delimiter' => ',',
        'encoding' => 'UTF-8',
    ],
];
