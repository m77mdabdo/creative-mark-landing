<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PixelSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function pixels(): View
    {
        return view('admin.pixels', ['px' => Setting::pixels()]);
    }

    public function savePixels(PixelSettingsRequest $request): RedirectResponse
    {
        Setting::savePixels($request->validated());

        return redirect()->route('admin.pixels')
            ->with('ok', 'اتحفظت. الصفحة بتشتغل بالبيكسلات الجديدة من دلوقتي.')
            ->header('X-LiteSpeed-Purge', '*');   // Hostinger: drop the cached landing page too
    }
}
