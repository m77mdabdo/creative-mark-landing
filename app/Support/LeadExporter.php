<?php

namespace App\Support;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;

class LeadExporter
{
    /** @return int rows written (header excluded) */
    public function toXlsx(Builder $query, string $path): int
    {
        @mkdir(dirname($path), 0775, true);
        $x = new XlsxWriter(rightToLeft: true);
        $x->addRow(Lead::SHEET_HEADERS, bold: true);

        $query->with('rep:id,name')->lazyById(2000)->each(function (Lead $lead) use ($x) {
            if ($x->full()) {
                return false; // Excel can't hold more; export a smaller date range
            }
            $x->addRow($lead->toSheetRow());
        });

        $x->save($path);

        return $x->rowCount() - 1;
    }
}
