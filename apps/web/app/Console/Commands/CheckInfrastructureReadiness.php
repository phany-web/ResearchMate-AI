<?php

namespace App\Console\Commands;

use App\Services\AiServiceClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Stringable;
use Throwable;

class CheckInfrastructureReadiness extends Command
{
    protected $signature = 'researchmate:infra-ready';
    protected $description = 'Check PostgreSQL with pgvector, Redis and authenticated internal AI readiness';

    public function handle(AiServiceClient $ai): int
    {
        $checks = [
            'PostgreSQL and pgvector' => fn (): bool => $this->databaseReady(),
            'Redis' => fn (): bool => $this->redisReady(),
            'AI service' => fn (): bool => $ai->isReady(),
        ];
        $ready = true;
        foreach ($checks as $label => $check) {
            try {
                $passed = $check();
            } catch (Throwable) {
                $passed = false;
            }
            if ($passed) {
                $this->info($label.' is ready.');
            } else {
                $this->error($label.' is not ready.');
                $ready = false;
            }
        }
        return $ready ? self::SUCCESS : self::FAILURE;
    }

    private function databaseReady(): bool
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') return false;
        $result = $connection->selectOne("SELECT '[1,2,3]'::vector <-> '[1,2,3]'::vector AS distance");
        return $result !== null && is_numeric($result->distance) && (float) $result->distance === 0.0;
    }

    private function redisReady(): bool
    {
        $result = Redis::connection()->ping();
        return $result === true || ((is_string($result) || $result instanceof Stringable)
            && in_array(strtoupper((string) $result), ['PONG', '+PONG'], true));
    }
}
