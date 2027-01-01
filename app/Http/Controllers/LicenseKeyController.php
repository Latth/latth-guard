<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateKeysRequest;
use App\Models\LicenseKey;
use App\Services\KeyService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LicenseKeyController extends Controller
{
    public function __construct(private KeyService $keys) {}

    public function index(Request $request)
    {
        $store = $request->user();
        $status = $request->query('status');

        $keys = $store->licenseKeys()
            ->with(['slots.account', 'slots.codes'])
            ->when($request->query('search'), fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('use_key', 'like', "%{$search}%")
                ->orWhereHas('slots', fn ($slots) => $slots->where('used_game', 'like', "%{$search}%"))))
            ->when(is_string($status), fn ($query) => $query->withState($status))
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('pages.store.codes', [
            'keys' => $keys,
            'status' => $status,
            'total' => $store->licenseKeys()->count(),
            'unused' => $store->licenseKeys()->whereNull('first_use')->count(),
        ]);
    }

    public function create(Request $request)
    {
        return view('pages.store.create-code', [
            'store' => $request->user(),
            'accounts' => $request->user()->sellableAccounts(),
            'waitOptions' => collect([0, 1, 2, 4, 6, 12, 24, 48, 72])
                ->mapWithKeys(fn (int $hours) => [$hours => $hours ? trans_choice(':count hour|:count hours', $hours) : __('No wait')]),
        ]);
    }

    public function store(GenerateKeysRequest $request)
    {
        $keys = $this->keys->generate(
            $request->user(),
            $request->integer('quantity'),
            $request->integer('account_id') ?: null,
            $request->input('prefix'),
            [
                'max_accounts' => $request->input('max_accounts'),
                'end_date' => $request->input('duration_days'),
                'refresh_get_time' => $request->input('refresh_get_time'),
                'max_codes' => $request->input('max_codes'),
            ],
        );

        if (! $request->boolean('download_txt')) {
            return redirect()->route('store.codes')->with('success', trans_choice(':count key is ready.|:count keys are ready.', $keys->count()));
        }

        $game = Str::slug((string) $keys->first()->slots()->value('used_game'), '_');

        return response()->streamDownload(
            fn () => print ($keys->pluck('use_key')->join("\n")),
            trim('keys_'.$game, '_').'_'.date('Y-m-d_H-i').'.txt',
        );
    }

    public function edit(Request $request, LicenseKey $key)
    {
        $key->load(['slots.account', 'slots.codes']);
        $key->slots->each->setRelation('licenseKey', $key);
        $accounts = $request->user()->sellableAccounts();

        return view('pages.store.edit-code', compact('key', 'accounts'));
    }

    /** slot_id verilirse o oyun değişir, verilmezse boş slota oyun eklenir. */
    public function assignGame(Request $request, LicenseKey $key)
    {
        $validated = $request->validate([
            'account_id' => 'required|integer',
            'slot_id' => 'nullable|integer',
        ]);

        isset($validated['slot_id'])
            ? $this->keys->replace($key->slots()->findOrFail($validated['slot_id']), (int) $validated['account_id'])
            : $this->keys->bind($key, (int) $validated['account_id']);

        return back()->with('success', __('Game saved.'));
    }

    public function updateLimits(Request $request, LicenseKey $key)
    {
        // Bağlı oyun sayısının altına inilemez
        $validated = $request->validate([
            'max_accounts' => ['required', 'integer', 'min:'.max(1, $key->slots()->count()), 'max:10'],
            'max_codes' => 'nullable|integer|min:1|max:10000',
        ]);

        $key->update($validated);

        return back()->with('success', __('Saved.'));
    }

    public function toggle(LicenseKey $key)
    {
        $key->update(['status' => $key->isDisabled() ? 1 : 0]);

        return back()->with('success', $key->isDisabled() ? __('Key disabled.') : __('Key enabled.'));
    }

    public function resetTimers(LicenseKey $key)
    {
        $this->keys->resetTimers($key);

        return back()->with('success', __('The wait and the code count have been reset.'));
    }

    public function destroy(LicenseKey $key)
    {
        $key->delete();

        return redirect()->route('store.codes')->with('success', __('Key deleted.'));
    }
}
