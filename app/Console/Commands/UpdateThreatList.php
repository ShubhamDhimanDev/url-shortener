<?php

namespace App\Console\Commands;

use App\Services\ThreatListService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateThreatList extends Command
{
    protected $signature = 'links:update-threat-list';

    protected $description = 'Download the list of dangerous websites that links may not point to';

    public function handle(ThreatListService $threats): int
    {
        try {
            $count = $threats->update();
        } catch (\Exception $e) {
            Log::error('Threat list: ' . $e->getMessage());
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(number_format($count) . ' dangerous websites are on the list.');

        return self::SUCCESS;
    }
}
