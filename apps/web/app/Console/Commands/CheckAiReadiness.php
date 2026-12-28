<?php

namespace App\Console\Commands;

use App\Services\AiServiceClient;
use Illuminate\Console\Command;

class CheckAiReadiness extends Command
{
    protected $signature = 'researchmate:ai-ready';

    protected $description = 'Check authenticated readiness of the private ResearchMate AI service';

    public function handle(AiServiceClient $client): int
    {
        if (! $client->isReady()) {
            $this->error('AI service is not ready.');

            return self::FAILURE;
        }

        $this->info('AI service is ready.');

        return self::SUCCESS;
    }
}
