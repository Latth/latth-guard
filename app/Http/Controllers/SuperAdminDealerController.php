<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\DealerApplication;
use App\Models\KeySlot;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Bayi yönetimi. Bayi, başvuru ve hesap sahipliği rotalardaki can: kurallarıyla denetlenir. */
class SuperAdminDealerController extends Controller
{
    // Yüksek seviye, alt seviyelerin hesaplarını da görür
    private const TIERS = ['bronze' => 1, 'silver' => 2, 'gold' => 3];

    public function index(Request $request)
    {
        $myStore = $request->user();
        $dealers = $myStore->dealers()->orderBy('store_name')->get();
        $applications = DealerApplication::where('invited_by_store_id', $myStore->id)->where('status', 'pending')->latest('id')->get();

        return view('pages.superadmin.dealers', compact('dealers', 'applications', 'myStore'));
    }

    /** Bayi başvurusu için tek kullanımlık referans kodu. */
    public function generateRefCode(Request $request)
    {
        $code = strtoupper(bin2hex(random_bytes(5)));
        $request->user()->update(['ref_code' => $code]);

        return back()->with('success', __('You have a new invite code. The old one no longer works.'));
    }

    public function approveApplication(Request $request, DealerApplication $application)
    {
        $error = DB::transaction(function () use ($request, $application) {
            // Kilit: aynı başvuru iki kez onaylanamaz
            if (DealerApplication::whereKey($application->id)->lockForUpdate()->value('status') !== 'pending') {
                return __('This application was already answered.');
            }

            // Giriş e-postayla yapıldığı için her mağazanın e-postası farklı olmalı
            if (Store::where('admin_email', $application->admin_email)->exists()) {
                return __('A store with this email already exists.');
            }

            $dealer = $request->user()->dealers()->create([
                'store_name' => $application->store_name,
                'admin_email' => $application->admin_email,
                'slug' => ltrim(Str::slug($application->store_name).'-'.strtolower(Str::random(4)), '-'),
                'tier' => 'bronze',
            ]);

            $application->update(['status' => 'approved', 'approved_store_id' => $dealer->id]);
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', __(':name is now your dealer.', ['name' => $application->store_name]));
    }

    public function rejectApplication(DealerApplication $application)
    {
        if ($application->status !== 'pending') {
            return back()->with('error', __('This application was already answered.'));
        }

        $application->update(['status' => 'rejected']);

        return back()->with('success', __('Application rejected.'));
    }

    public function dealerDetail(Request $request, Store $dealer)
    {
        $accounts = $request->user()->accounts()->orderBy('title')->get();
        $accessMap = $dealer->accountAccess->keyBy('account_id');

        // Bayinin her hesabı kaç anahtara bağladığı
        $keyCountMap = KeySlot::whereNotNull('account_id')
            ->whereHas('licenseKey', fn ($query) => $query->where('store_id', $dealer->id))
            ->selectRaw('account_id, count(*) as cnt')
            ->groupBy('account_id')
            ->pluck('cnt', 'account_id');

        return view('pages.superadmin.dealer-detail', [
            'dealer' => $dealer,
            'accounts' => $accounts,
            'accessMap' => $accessMap,
            'keyCountMap' => $keyCountMap,
            'openAccounts' => $accessMap->where('enabled', true)->whereIn('account_id', $accounts->modelKeys())->count(),
            'keysThisMonth' => $dealer->licenseKeys()->where('created_at', '>=', now()->startOfMonth())->count(),
            'customers' => $dealer->licenseKeys()->whereNotNull('customer_id')->distinct()->count('customer_id'),
        ]);
    }

    public function toggleAccountAccess(Store $dealer, Account $account)
    {
        $access = $dealer->accountAccess()->firstOrCreate(['account_id' => $account->id], ['enabled' => false]);
        $access->update(['enabled' => ! $access->enabled]);

        return back()->with('success', __('Saved.'));
    }

    /** Bayinin bu hesabı en çok kaç anahtara bağlayabileceği; boş = sınırsız. */
    public function updateAccountLimit(Request $request, Store $dealer, Account $account)
    {
        $validated = $request->validate(['max_keys' => 'nullable|integer|min:1|max:1000000']);

        $dealer->accountAccess()->updateOrCreate(['account_id' => $account->id], ['max_keys' => $validated['max_keys'] ?? null]);

        return back()->with('success', __('Saved.'));
    }

    /** Seviye değişince, seviyesi belirlenmiş hesapların erişimi de ona göre açılır veya kapanır. */
    public function updateDealerTier(Request $request, Store $dealer)
    {
        $validated = $request->validate(['tier' => 'required|in:bronze,silver,gold']);
        $dealer->update($validated);

        foreach ($request->user()->accounts()->whereNotNull('min_tier')->get() as $account) {
            $dealer->accountAccess()->updateOrCreate(
                ['account_id' => $account->id],
                ['enabled' => self::TIERS[$account->min_tier] <= self::TIERS[$dealer->tier]],
            );
        }

        return back()->with('success', __('Level saved. Access to accounts that have a level was updated.'));
    }

    public function updateAccountTier(Request $request, Store $dealer, Account $account)
    {
        $validated = $request->validate(['min_tier' => 'nullable|in:bronze,silver,gold']);
        $account->update(['min_tier' => $validated['min_tier'] ?? null]);

        return back()->with('success', __('Saved.'));
    }

    public function bulkAccess(Request $request, Store $dealer)
    {
        $action = $request->validate(['action' => 'required|in:enable_all,disable_all,enable_show_for_all'])['action'];

        if ($action === 'disable_all') {
            $dealer->accountAccess()->update(['enabled' => false]);

            return back()->with('success', __('All accounts are closed.'));
        }

        $accountIds = $request->user()->accounts()
            ->when($action === 'enable_show_for_all', fn ($query) => $query->where('show_for_all', 1))
            ->pluck('id');

        foreach ($accountIds as $accountId) {
            $dealer->accountAccess()->updateOrCreate(['account_id' => $accountId], ['enabled' => true]);
        }

        return back()->with('success', $action === 'enable_all' ? __('All accounts are open.') : __('Accounts open to everyone are open.'));
    }

    /** Bayinin üretebileceği toplam anahtar; boş = sınırsız. */
    public function updateDealerLimit(Request $request, Store $dealer)
    {
        $validated = $request->validate(['max_generate' => 'nullable|integer|min:0|max:1000000000']);
        $dealer->update(['max_generate' => $validated['max_generate'] ?? null]);

        return back()->with('success', __('Saved.'));
    }
}
