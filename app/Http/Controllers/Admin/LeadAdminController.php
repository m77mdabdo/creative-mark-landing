<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLeadRequest;
use App\Models\Lead;
use App\Models\Rep;
use App\Support\LeadExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LeadAdminController extends Controller
{
    private const FILTERS = ['q', 'status', 'source', 'city', 'start', 'activity', 'rep', 'from', 'to', 'dup'];

    /** Only short plain-text filter values; arrays or huge strings from a tampered URL are dropped. */
    private static function filters(Request $request): array
    {
        return array_filter($request->only(self::FILTERS), fn ($v) => is_string($v) && mb_strlen($v) <= 100);
    }

    public function index(Request $request): View
    {
        $filters = self::filters($request);

        // simplePaginate: no COUNT(*) over a million rows on every page view.
        $leads = Lead::query()->with('rep:id,name')->filter($filters)
            ->orderByDesc('id')->simplePaginate(50)->withQueryString();

        $stats = Cache::remember('lead-stats', 60, function () {
            $today = now('Asia/Riyadh')->startOfDay()->utc();

            return [
                'total' => Lead::count(),
                'today' => Lead::where('created_at', '>=', $today)->count(),
                'new' => Lead::where('status', 'new')->count(),
                'unsynced' => Lead::whereNull('sheet_synced_at')->count(),
            ];
        });

        return view('admin.leads', [
            'leads' => $leads,
            'filters' => $filters,
            'stats' => $stats,
            'reps' => Rep::orderBy('name')->get(['id', 'name', 'active']),
        ]);
    }

    public function stats(\App\Support\LeadStats $stats): View
    {
        return view('admin.stats', $stats->get());
    }

    public function update(UpdateLeadRequest $request, Lead $lead): RedirectResponse
    {
        $lead->update($request->validated());

        if ($lead->wasChanged('show_in_feed')) {
            Cache::increment('activity-version');   // the notifications drop or show this booking at once

            return back()->with('ok', $lead->code.($lead->show_in_feed ? ' بقى ظاهر في الإشعارات.' : ' اتشال من الإشعارات.'))
                ->header('X-LiteSpeed-Purge', '/activity');
        }

        return back()->with('ok', 'تم حفظ '.$lead->code);
    }

    public function export(Request $request, LeadExporter $exporter): BinaryFileResponse
    {
        @set_time_limit(0);
        $path = storage_path('app/private/exports/leads-'.now('Asia/Riyadh')->format('Y-m-d-His').'-'.bin2hex(random_bytes(3)).'.xlsx');
        $exporter->toXlsx(Lead::query()->filter(self::filters($request)), $path);

        return response()->download($path, basename($path))->deleteFileAfterSend();
    }
}
