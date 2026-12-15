<?php

namespace App\Console\Commands;

use App\Services\VisitWorkflowService;
use Illuminate\Console\Command;

class CloseExpiredVisitsCommand extends Command
{
    protected $signature = 'visits:close-expired {--hours=24 : Maximum active hours before marking a visit as eloped}';

    protected $description = 'Automatically stop active queue visits exceeding the 24-hour clinic limit and mark them as eloped';

    public function handle(VisitWorkflowService $workflowService): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $count = $workflowService->closeExpiredVisits($hours);

        $this->info("Closed {$count} expired visit(s) exceeding {$hours} hour(s).");

        return self::SUCCESS;
    }
}
