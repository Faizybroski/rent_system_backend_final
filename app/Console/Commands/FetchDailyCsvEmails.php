<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ImapCsvFetcher;
use App\Services\TenantCsvProcessor;

class FetchDailyCsvEmails extends Command
{
    protected $signature = 'mail:fetch-daily';
    protected $description = 'Fetch daily CSV attachments and import them';

    public function handle()
    {
        $fetcher = new ImapCsvFetcher();
        $processor = new TenantCsvProcessor();
        $files = $fetcher->fetch('Daily Dashboard Report', 'donotreply@rentmanager.com');
        foreach ($files as $file) {
            $processor->process($file);
        }
        return 0;
    }
}
