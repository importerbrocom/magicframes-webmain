<?php

namespace App\Console\Commands;

use App\Models\Enquiry;
use App\Services\CrmLeads;
use Illuminate\Console\Command;

class CrmPush extends Command
{
    protected $signature = 'crm:push {--all : Also send enquiries that gave up after many failed attempts}';

    protected $description = 'Send enquiries that are not yet in the CRM (Leads) to the CRM';

    public function handle(CrmLeads $crm): int
    {
        if (! $crm->enabled()) {
            $this->line('CRM_LEADS_URL / CRM_LEADS_TOKEN are not set - nothing to do.');

            return self::SUCCESS;
        }

        $query = Enquiry::whereNull('crm_synced_at')->orderBy('id');
        if (! $this->option('all')) {
            $query->where('crm_attempts', '<', CrmLeads::MAX_ATTEMPTS);
        }

        $sent = 0;
        $failed = 0;
        $query->chunkById(50, function ($rows) use ($crm, &$sent, &$failed) {
            foreach ($rows as $e) {
                $crm->push($e) ? $sent++ : $failed++;
            }
        });

        $this->info("$sent sent to the CRM, $failed failed.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
