<?php

declare(strict_types=1);

namespace App\Services\Health;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;

class HealthService
{
    public function basic(): array
    {
        return [
            'service' => 'medcore-backend',
            'status' => 'ok',
            'version' => 'v1',
        ];
    }

    public function dependencies(): array
    {
        return [
            'mariadb' => $this->checkMariaDB(),
            'redis' => $this->checkRedis(),
            'minio' => $this->checkMinIO(),
        ];
    }

    public function allUp(): bool
    {
        foreach ($this->dependencies() as $status) {
            if ($status !== 'up') {
                return false;
            }
        }

        return true;
    }

    private function checkMariaDB(): string
    {
        try {
            DB::select('SELECT 1');

            return 'up';
        } catch (\Throwable) {
            return 'down';
        }
    }

    private function checkRedis(): string
    {
        try {
            Redis::connection()->ping();

            return 'up';
        } catch (\Throwable) {
            return 'down';
        }
    }

    private function checkMinIO(): string
    {
        try {
            $endpoint = config('filesystems.disks.s3.endpoint', 'http://minio:9000');
            $response = Http::timeout(5)->get("{$endpoint}/minio/health/live");

            return $response->successful() ? 'up' : 'down';
        } catch (\Throwable) {
            return 'down';
        }
    }
}
