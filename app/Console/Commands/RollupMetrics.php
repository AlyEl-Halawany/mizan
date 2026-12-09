<?php

namespace App\Console\Commands;

use App\Domain\Reporting\DailyMetricsRollup;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RollupMetrics extends Command
{
    protected $signature = 'metrics:rollup {--date= : Day to recompute, defaults to yesterday}';

    protected $description = 'Recompute daily merchant metrics for one day.';

    public function handle(DailyMetricsRollup $rollup): int
    {
        $date = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))
            : Carbon::yesterday();

        $count = $rollup->forDate($date);

        $this->info("Rolled up {$count} merchant(s) for {$date->toDateString()}.");

        return self::SUCCESS;
    }
}
