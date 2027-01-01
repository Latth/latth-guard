<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterCustomerRequest;
use App\Models\Account;
use App\Models\Customer;
use App\Models\LicenseKey;
use App\Models\Store;
use App\Services\RewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class CustomerAuthController extends Controller
{
    public function showLogin()
    {
        return view('pages.customer.auth.login', ['covers' => Account::showcase(2)]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Rota sınırı IP başınadır; bu sınır farklı IP'lerden aynı hesabın denenmesini de durdurur
        $limitKey = 'customer-login:'.hash('sha256', mb_strtolower($credentials['username']));

        if (RateLimiter::tooManyAttempts($limitKey, 20)) {
            return back()->withErrors(['username' => __('Too many attempts. Try again in a few minutes.')])->withInput();
        }

        if (! auth('customer')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($limitKey, 900);

            return back()->withErrors(['username' => __('Invalid username or password.')])->withInput();
        }

        $request->session()->regenerate();

        return redirect()->intended(route('customer.my-games'));
    }

    public function showRegister()
    {
        return view('pages.customer.auth.register', ['covers' => Account::showcase(2)]);
    }

    public function register(RegisterCustomerRequest $request)
    {
        $customer = Customer::create([...$request->validated(), 'name' => $request->validated('username')]);

        auth('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('customer.my-games');
    }

    public function logout(Request $request)
    {
        auth('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login');
    }

    public function myGames(RewardService $rewards)
    {
        $customer = auth('customer')->user();

        // Kapatılmamış tüm anahtarlar, hediyeler dahil
        $allKeys = $customer->licenseKeys()
            ->where('status', '!=', 0)
            ->with(['store', 'slots.account'])
            ->orderByDesc('id')
            ->get();
        $allKeys->each(fn ($key) => $key->slots->each(fn ($slot) => $slot->account?->onlyGameDetails()));

        $stores = $allKeys->pluck('store')->keyBy('id');

        // Mağaza başına, hediyeler hariç toplam oyun
        $gameCounts = $stores->map(fn (Store $store) => $allKeys
            ->where('store_id', $store->id)
            ->where('is_reward', false)
            ->sum(fn ($key) => $key->slots->count()));

        $rewards = $stores->map(fn (Store $store) => $rewards->progress($customer, $store))->filter();

        return view('pages.customer.my-games', compact('allKeys', 'stores', 'rewards', 'gameCounts'));
    }

    public function claimReward(Store $store, RewardService $rewards)
    {
        $key = $rewards->claim(auth('customer')->user(), $store);

        session()->put('customer_code_info', ['use_key' => $key->use_key]);

        return redirect()->route('customer.game-select')
            ->with('success', __('Your free game is ready. Pick one.'));
    }

    // Müşterinin kendi anahtarını oturuma alıp hesap sayfasına gönderir
    public function enterKey(Request $request, LicenseKey $key)
    {
        abort_unless($key->customer_id === auth('customer')->id(), 403);

        session()->put('customer_code_info', ['use_key' => $key->use_key]);

        $accountId = $key->slots()->find($request->integer('slot_id'))?->account_id;

        // Oyun seçilmediyse boş hakka oyun eklenecektir
        return $accountId === null && $key->freeSlots() > 0
            ? redirect()->route('customer.game-select')
            : redirect()->route('customer.account-details', array_filter(['account' => $accountId]));
    }
}
