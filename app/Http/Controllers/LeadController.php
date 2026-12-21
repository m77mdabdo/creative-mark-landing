<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeadRequest;
use App\Services\LeadService;
use App\Services\SheetSync;
use App\Mail\NewLeadMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class LeadController extends Controller
{
    public function store(StoreLeadRequest $request, LeadService $leads): JsonResponse
    {
        $d = $request->validated();

        // Honeypot filled: answer like a success so bots learn nothing, store nothing.
        if (filled($d['site'] ?? null)) {
            return response()->json(['ok' => true, 'id' => 'ignored']);
        }
        if ((int) $d['fillMs'] < config('landing.min_fill_ms')) {
            return response()->json(['ok' => false, 'error' => 'too_fast'], 422);
        }

        ['lead' => $lead, 'replayed' => $replayed] = $leads->store($d, $request->ip());

        if (! $replayed) {
            $id = $lead->id;
            // Runs after the visitor already has the answer.
            dispatch(function () use ($id) {
                // Only where the server hands the visitor their answer first (PHP-FPM / LiteSpeed). Elsewhere
                // (php artisan serve) the visitor would wait for Google; the every-minute sync sends it instead.
                if (self::answersBeforeAfterwork()) {
                    try {
                        if (\Illuminate\Support\Facades\Cache::add('sheet-sync-kick', 1, 15)) {
                            app(SheetSync::class)->syncPending(limit: 200);
                        }
                    } catch (\Throwable $e) {
                        Log::warning('sheet sync after lead failed', ['lead' => $id, 'e' => $e->getMessage()]);
                    }
                }
                if (self::answersBeforeAfterwork()) {
                    try {
                        app(\App\Services\MetaConversions::class)->sendPending(limit: 100);
                    } catch (\Throwable $e) {
                        Log::warning('meta capi after lead failed', ['lead' => $id, 'e' => class_basename($e)]);
                    }
                }
                if ($to = config('landing.notify_email')) {
                    try {
                        Mail::to($to)->send(new NewLeadMail(\App\Models\Lead::with('rep')->find($id)));
                    } catch (\Throwable $e) {
                        Log::warning('lead email failed', ['lead' => $id, 'e' => $e->getMessage()]);
                    }
                }
            })->afterResponse();
        }

        return response()->json([
            'ok' => true,
            'id' => $lead->code,
            'duplicate' => $lead->is_duplicate || $replayed,
        ]);
    }

    /** True when the response reaches the visitor before the work queued with afterResponse() runs. */
    public static function answersBeforeAfterwork(): bool
    {
        return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
    }

    public function token(): JsonResponse
    {
        return response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store');
    }
}
