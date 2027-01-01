<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificationRequest;
use App\Http\Requests\PlatformRequest;
use App\Http\Requests\StoreDomainRequest;
use App\Models\Account;
use App\Models\Customer;
use App\Models\DealerApplication;
use App\Models\LicenseKey;
use App\Models\LinkedLogin;
use App\Models\LoginCode;
use App\Models\Notification;
use App\Models\Platform;
use App\Models\Store;
use App\Services\KeyService;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $totalKeys = LicenseKey::count();

        return view('pages.superadmin.dashboard', [
            'totalStores' => Store::count(),
            'totalDealers' => Store::whereNotNull('parent_store_id')->count(),
            'totalAccounts' => Account::count(),
            'totalKeys' => $totalKeys,
            'usedPercent' => $totalKeys > 0 ? round(LicenseKey::whereNotNull('first_use')->count() / $totalKeys * 100) : 0,
            'codesToday' => LoginCode::where('taken_at', '>=', today())->count(),
            'notifications' => Notification::where('status', 1)->latest()->take(3)->get(),
            'applications' => DealerApplication::where('invited_by_store_id', $request->user()->id)->where('status', 'pending')->latest('id')->get(),
        ]);
    }

    public function stores()
    {
        $stores = Store::withCount('licenseKeys')
            ->addSelect(['customers_count' => LicenseKey::selectRaw('COUNT(DISTINCT customer_id)')->whereColumn('store_id', 'stores.id')])
            ->orderByDesc('superadmin')
            ->orderBy('store_name')
            ->get();

        return view('pages.superadmin.stores', compact('stores'));
    }

    public function storeCustomers(Request $request, Store $store)
    {
        $search = $request->query('search');

        $customers = Customer::query()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('username', 'like', "%{$search}%")
                ->orWhereHas('licenseKeys', fn ($keys) => $keys->where('store_id', $store->id)->where('use_key', 'like', "%{$search}%"))))
            ->whereHas('licenseKeys', function ($query) use ($store) {
                $query->where('store_id', $store->id);
            })
            ->with([
                'licenseKeys' => function ($query) use ($store) {
                    $query->where('store_id', $store->id)
                        ->with('slots.account')
                        ->orderByDesc('id');
                },
            ])
            ->orderBy('username')
            ->paginate(20)
            ->withQueryString();

        return view('pages.superadmin.store-customers', compact('store', 'customers'));
    }

    public function addRewardKey(Request $request, Store $store, Customer $customer, KeyService $keys)
    {
        $request->validate([
            'prefix' => 'nullable|string|max:20|regex:/^[A-Za-z0-9_-]+$/',
        ]);

        if (! $customer->licenseKeys()->where('store_id', $store->id)->exists()) {
            return back()->with('error', __('This customer does not belong to this store.'));
        }

        $key = $keys->generateReward($store, $customer, $request->input('prefix'));

        return back()->with('success', __('Gift key for :name: :key', ['name' => $customer->username, 'key' => $key->use_key]));
    }

    public function toggleStore(Store $store)
    {
        if ($store->superadmin) {
            return back()->with('error', __('The super admin store cannot be turned off.'));
        }

        $store->update(['global_access' => ! $store->global_access]);

        return back()->with('success', $store->global_access ? __(':name can use the panel.', ['name' => $store->store_name]) : __(':name cannot use the panel. Its keys still work.', ['name' => $store->store_name]));
    }

    public function deleteStore(Store $store)
    {
        if ($store->superadmin) {
            return back()->with('error', __('The super admin store cannot be deleted.'));
        }

        $store->delete();

        return back()->with('success', __('Store deleted.'));
    }

    public function updateStoreDomain(StoreDomainRequest $request, Store $store)
    {
        $store->update($request->validated());

        return back()->with('success', __('The domain of :name is saved.', ['name' => $store->store_name]));
    }

    /** ?edit=id verilirse yandaki form o duyuruyu düzenler. */
    public function notifications(Request $request)
    {
        return view('pages.superadmin.notifications', [
            'notifications' => Notification::latest()->latest('id')->get(),
            'editing' => Notification::find($request->integer('edit')) ?? new Notification,
        ]);
    }

    public function storeNotification(NotificationRequest $request)
    {
        Notification::create($request->validated());

        return back()->with('success', __('Notice saved.'));
    }

    public function updateNotification(NotificationRequest $request, Notification $notification)
    {
        $notification->update($request->validated());

        return redirect()->route('superadmin.notifications')->with('success', __('Notice saved.'));
    }

    public function toggleNotification(Notification $notification)
    {
        $notification->update(['status' => ! $notification->status]);

        return back()->with('success', $notification->status ? __('The notice is live.') : __('The notice is hidden.'));
    }

    public function deleteNotification(Notification $notification)
    {
        $notification->delete();

        return back()->with('success', __('Notice deleted.'));
    }

    public function platforms()
    {
        return view('pages.superadmin.platforms', [
            'platforms' => Platform::orderBy('name')->get(),
            // İkinci girişler de sayılır: kullanılan bir platform boş görünmesin
            'accountCounts' => Account::pluck('platform_name')->concat(LinkedLogin::pluck('platform_name'))->countBy(),
        ]);
    }

    public function togglePlatform(Platform $platform)
    {
        $platform->update(['active' => ! $platform->active]);

        return back()->with('success', __('Saved.'));
    }

    public function storePlatform(PlatformRequest $request)
    {
        Platform::create($request->validated());

        return back()->with('success', __('Platform added.'));
    }

    public function deletePlatform(Platform $platform)
    {
        $platform->delete();

        return back()->with('success', __('Platform deleted.'));
    }
}
