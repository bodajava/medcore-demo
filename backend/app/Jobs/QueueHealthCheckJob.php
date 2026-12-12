<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Minimal heartbeat job used by operations to prove that a queue worker is
 * alive and processing jobs (it appends a nonce to the queue health log).
 * Dispatched on the default queue by default; callers may re-queue it to
 * verify a specific queue (e.g. medication-imports) end to end.
 */
class QueueHealthCheckJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public readonly string $nonce) {}

    public function handle(): void
    {
        $line = now()->toIso8601String().'|'.$this->nonce."\n";

        file_put_contents(storage_path('logs/queue-health.log'), $line, FILE_APPEND);
    }
}
