<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RepRequest;
use App\Models\Rep;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RepController extends Controller
{
    public function index(): View
    {
        return view('admin.reps', ['reps' => Rep::withCount('leads')->orderBy('id')->get()]);
    }

    public function store(RepRequest $request): RedirectResponse
    {
        // New rep joins the rotation at the current minimum, so they are next in line without receiving a flood of leads.
        $rep = new Rep($request->validated() + ['active' => true]);
        $rep->assigned_count = (int) Rep::where('active', true)->min('assigned_count');
        $rep->save();

        \Illuminate\Support\Facades\Cache::forget('active-rep-ids'); // new leads see the change at once

        return back()->with('ok', 'تمت إضافة '.$rep->name);
    }

    public function update(RepRequest $request, Rep $rep): RedirectResponse
    {
        $data = $request->validated();
        // Re-activated rep re-joins at the current minimum (otherwise they'd receive every lead until they catch up).
        if (($data['active'] ?? false) && ! $rep->active) {
            $rep->assigned_count = (int) Rep::where('active', true)->min('assigned_count');
        }
        $rep->fill($data)->save();

        \Illuminate\Support\Facades\Cache::forget('active-rep-ids');

        return back()->with('ok', 'تم الحفظ');
    }
}
