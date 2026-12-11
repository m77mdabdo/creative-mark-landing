<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Support\LeadExporter;
use Illuminate\Console\Command;

class ExportLeads extends Command
{
    protected $signature = 'leads:export {path? : output .xlsx path} {--from=} {--to=} {--status=} {--source=}';

    protected $description = 'Export leads to an Excel file (for very large exports, faster than the browser)';

    public function handle(LeadExporter $exporter): int
    {
        $path = $this->argument('path') ?: storage_path('app/private/exports/leads-'.now('Asia/Riyadh')->format('Y-m-d-His').'.xlsx');
        $t = microtime(true);
        $n = $exporter->toXlsx(Lead::query()->filter(array_filter($this->options())), $path);
        $this->info(sprintf('%d rows → %s (%.1fs, %.1f MB, peak mem %.0f MB)', $n, $path, microtime(true) - $t, filesize($path) / 1048576, memory_get_peak_usage(true) / 1048576));

        return self::SUCCESS;
    }
}
