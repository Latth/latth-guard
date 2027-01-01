<?php

namespace App\Http\Controllers;

use App\Http\Requests\BindGameRequest;
use App\Http\Requests\CheckCodeRequest;
use App\Http\Requests\StoreReportRequest;
use App\Models\Account;
use App\Models\AccountReport;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\Notification;
use App\Models\Store;
use App\Services\KeyService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private KeyService $keys) {}

    public function index()
    {
        // Oturumda hâlâ geçerli bir anahtar varsa "kaldığın yere dön" gösterilir
        $key = LicenseKey::firstWhere('use_key', session('customer_code_info.use_key'));
        $lastGames = $key?->isUsable() ? $key->gameTitles() : null;

        $covers = Account::showcase(5);

        return view('pages.customer.index', compact('lastGames', 'covers'));
    }

    public function show(Request $request)
    {
        $code = $this->sessionKey();

        // Hesabı silinmiş oyunlar gösterilmez ama anahtarın hakkından düşülmüş kalır
        $slots = $code->slots()->with(['account.linkedLogin', 'codes'])->get()->whereNotNull('account')->values();

        if ($slots->isEmpty() && $code->freeSlots() > 0) {
            return redirect()->route('customer.game-select');
        }

        // Yalnızca açılan oyunun giriş bilgileri sayfaya yazılır
        $slot = $slots->firstWhere('account_id', $request->integer('account')) ?? $slots->first();

        if ($slot) {
            $this->keys->startUsage($code, $request->ip());
            $slot->setRelation('licenseKey', $code);
        }

        return view('pages.customer.details', [
            'code' => $code,
            'slots' => $slots,
            'slot' => $slot,
            'notifications' => Notification::where('public', true)->where('status', 1)->latest()->get(),
            'storeEvents' => $code->store->events()->where('status', 1)->latest()->get(),
            'predefinedEvents' => $code->store->activePredefinedEvents,
        ]);
    }

    public function showGameSelect()
    {
        $code = $this->sessionKey();

        if ($code->freeSlots() < 1) {
            return redirect()->route('customer.account-details');
        }

        $slotCount = $code->slots()->count();
        $boundAccountIds = $code->slots()->pluck('account_id')->filter()->values()->all();
        $accounts = $code->store->sellableAccounts()->map->onlyGameDetails();

        return view('pages.customer.game-select', compact('accounts', 'code', 'slotCount', 'boundAccountIds'));
    }

    public function report(Request $request)
    {
        $code = $this->sessionKey();
        $accounts = $code->slots()->with('account')->get()->pluck('account')->filter();
        $account = $accounts->firstWhere('id', $request->integer('account')) ?? $accounts->first();

        return view('pages.customer.report', compact('account', 'code'));
    }

    public function storeReport(StoreReportRequest $request)
    {
        // Mağaza, anahtar ve hesap formdan değil müşterinin oturumundaki anahtardan alınır
        $code = $this->sessionKey();
        $accountIds = $code->slots()->pluck('account_id');
        $accountId = $request->integer('account_id');

        AccountReport::create([
            ...$request->safe()->only(['urgency', 'description', 'contact', 'purchase_source']),
            'problem' => $request->validated('problem_id'),
            'store_id' => $code->store_id,
            'use_key' => $code->use_key,
            'account_id' => $accountIds->contains($accountId) ? $accountId : $accountIds->first(),
            'status' => 1,
        ]);

        return redirect()->route('customer.account-details')->with('success', __('Your report was sent to the store.'));
    }

    public function checkCode(CheckCodeRequest $request)
    {
        $code = LicenseKey::firstWhere('use_key', $request->validated('code'));

        if (! $code) {
            return back()->withInput()->with('invalid_code_error', __('We could not find this key. The end of the code may be missing, copy it from the message again.'));
        }

        if (! $code->isUsable()) {
            return back()->withInput()->with('invalid_code_error', $this->unusableKeyMessage($code));
        }

        session()->put('customer_code_info', ['use_key' => $code->use_key]);

        // Giriş yapmış müşteriye kodu bağla
        if (auth('customer')->check() && ! $code->customer_id) {
            $code->update(['customer_id' => auth('customer')->id()]);
        }

        return redirect()->route($code->freeSlots() > 0 ? 'customer.game-select' : 'customer.account-details');
    }

    public function bindGame(BindGameRequest $request)
    {
        $code = LicenseKey::where('use_key', $request->validated('code'))->firstOrFail();

        if ($code->freeSlots() < 1) {
            return redirect()->route('customer.account-details');
        }

        $this->keys->bind($code, (int) $request->validated('account_id'));
        $this->keys->startUsage($code, $request->ip());

        if ($code->freeSlots() > 0) {
            return redirect()->route('customer.game-select')
                ->with('success', __('Game added. You can pick another one.'));
        }

        return redirect()->route('customer.account-details');
    }

    public function showLanding(string $slug)
    {
        $store = $this->findStore($slug);

        $accounts = $store->sellableAccounts();

        // Kapağı olan ve herkese açık oyunlar önce
        $featuredGames = $accounts->shuffle()
            ->sortByDesc(fn ($account) => [$account->steam_app_id || $account->custom_cover_url, $account->show_for_all])
            ->take(6)
            ->map->onlyGameDetails();

        $recentSales = KeySlot::with(['account', 'licenseKey'])
            ->join('license_keys', 'license_keys.id', '=', 'key_slots.license_key_id')
            ->where('license_keys.store_id', $store->id)
            ->whereNotNull('license_keys.first_use')
            ->whereNotNull('used_game')
            ->orderByDesc('license_keys.first_use')
            ->limit(40)
            ->get('key_slots.*')
            ->unique('used_game')
            ->take(10)
            ->map(fn (KeySlot $slot) => [
                'title' => $slot->used_game,
                'account' => $slot->account?->onlyGameDetails(),
                'at' => $slot->licenseKey->first_use,
            ]);

        $activeEvents = $store->activePredefinedEvents;

        // Ödül kampanyası bilette, kalan kampanyalar mağazanın duyurularıyla birlikte görünür
        $announcements = $store->events()->where('status', 1)->latest()->get()->map(fn ($event) => [$event->title, $event->content])
            ->concat($activeEvents->whereNull('reward_threshold')->map(fn ($event) => [__($event->title), __($event->description)]));

        return view('pages.customer.store-landing', [
            'store' => $store,
            'totalGames' => $accounts->count(),
            'featuredGames' => $featuredGames,
            'recentSales' => $recentSales,
            'reviews' => $store->reviews()->where('status', 1)->latest()->get(),
            'activeEvents' => $activeEvents,
            'announcements' => $announcements,
        ]);
    }

    public function showGames(string $slug)
    {
        $store = $this->findStore($slug);

        // Herkese açık sayfa: kullanıcı adı, e-posta ve notlar gönderilmez
        $accounts = $store->sellableAccounts()->map->onlyGameDetails();

        return view('pages.customer.games', compact('accounts', 'store'));
    }

    /** Müşterinin girdiği anahtar. Yoksa veya artık geçersizse ana sayfaya döndürür. */
    private function sessionKey(): LicenseKey
    {
        $useKey = session('customer_code_info')['use_key'] ?? null;
        $code = $useKey ? LicenseKey::firstWhere('use_key', $useKey) : null;

        if ($code?->isUsable()) {
            return $code;
        }

        session()->forget('customer_code_info');
        $response = redirect()->route('home');

        throw new HttpResponseException($code
            ? $response->with('invalid_code_error', $this->unusableKeyMessage($code))
            : $response);
    }

    private function unusableKeyMessage(LicenseKey $code): string
    {
        return $code->isDisabled()
            ? __('This key has been disabled.')
            : __('This key has expired.');
    }

    private function findStore(string $slug): Store
    {
        return Store::firstWhere('slug', $slug)
            ?? throw new HttpResponseException(redirect()->route('home')->with('invalid_code_error', __('Store not found.')));
    }
}
