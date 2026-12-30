<?php

namespace App\Console\Commands;

use App\Models\Visitor;
use App\Models\VisitorPageView;
use Illuminate\Console\Command;

class PruneVisitorsCommand extends Command
{
    /** One more than the 12 months shown in the chart */
    private const KEEP_MONTHS = 13;

    protected $signature = 'visitors:prune';

    protected $description = 'Delete visitor log entries older than 13 months';

    public function handle(): int
    {
        $before = now()->subMonths(self::KEEP_MONTHS)->startOfDay();
        $deleted = 0;

        do {
            $deleted += $count = VisitorPageView::where('created_at', '<', $before)->limit(5000)->delete();
        } while ($count > 0);

        do {
            $count = Visitor::where('last_seen_at', '<', $before)->limit(5000)->delete();
        } while ($count > 0);

        $this->info("Deleted {$deleted} old page views.");

        return self::SUCCESS;
    }
}
