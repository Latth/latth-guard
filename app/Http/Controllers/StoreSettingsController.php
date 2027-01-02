<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSettingsRequest;
use App\Models\Store;
use App\Services\ThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoreSettingsController extends Controller
{
    public function edit(Request $request, ThemeService $themes)
    {
        return view('pages.store.settings', ['store' => $request->user(), 'themes' => $themes]);
    }

    public function update(StoreSettingsRequest $request)
    {
        $store = $request->user();
        $oldLogo = $store->logo;
        $store->fill($request->safe()->except(['logo', 'remove_logo']));

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store(Store::LOGO_FOLDER, 'local');
            abort_if($path === false, 500, 'The logo could not be written to storage/app/private.');
            $store->logo = $path;
        } elseif ($request->boolean('remove_logo')) {
            $store->logo = null;
        }

        $store->save();

        if ($oldLogo && $oldLogo !== $store->logo) {
            Storage::disk('local')->delete($oldLogo);
        }

        return back()->with('success', __('Saved.'));
    }

    /** Herkese açık logo. Adreste logoya bağlı ?v= olduğu için tarayıcı uzun süre saklayabilir. */
    public function logo(string $store)
    {
        $logo = Store::whereKey($store)->value('logo');
        abort_unless($logo && Storage::disk('local')->exists($logo), 404);

        return Storage::disk('local')->response($logo, headers: ['Cache-Control' => 'public, max-age=31536000, immutable']);
    }
}
