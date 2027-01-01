<?php

namespace App\Http\Controllers;

use App\Exceptions\KeyException;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\Store;
use App\Services\CodeService;
use App\Services\KeyService;
use Illuminate\Http\Request;

/** Dış API. Anahtar doğrulaması AuthenticateApiKey'de, KeyException'ın JSON'a çevrilmesi bootstrap/app.php'dedir. */
class APIController extends Controller
{
    public function __construct(private KeyService $keys, private CodeService $codes) {}

    public function auth(Request $request)
    {
        $store = $this->store($request);

        return response()->json([
            'store' => $store->only(['id', 'slug', 'store_name']),
            'accounts' => $store->sellableAccounts()->load('linkedLogin')->map(fn ($account) => [
                'id' => $account->id,
                'title' => $account->title,
                'otp_type' => $account->codeSummary()['otp_type'],
                'app_id' => $account->steam_app_id,
            ]),
        ]);
    }

    public function createKey(Request $request)
    {
        $data = $request->validate([
            'account_id' => 'required|integer',
            'end_date' => 'nullable|integer|min:1|max:36500',
            'refresh_get_time' => 'nullable|integer|min:0|max:8760',
            'max_codes' => 'nullable|integer|min:1|max:10000',
            'prefix' => 'nullable|string|max:20|regex:/^[A-Za-z0-9_-]+$/',
        ]);
        $store = $this->store($request);

        // Panel erişimi kapalı mağaza yeni anahtar üretemez; verilmiş anahtarlar çalışır
        if (! $store->canUsePanel()) {
            throw new KeyException('Access to this store has been turned off.', 403);
        }

        $key = $this->keys->generate($store, 1, (int) $data['account_id'], $data['prefix'] ?? null, $data)->first();
        $slot = $key->slots()->first();

        return response()->json([
            'use_key' => $key->use_key,
            'account_id' => $slot->account_id,
            'game' => $slot->used_game,
            'end_date' => $key->end_date,
        ], 201);
    }

    /** Mağazanın herkese açık oyunları. */
    public function getGames(Request $request)
    {
        $games = $this->store($request)->sellableAccounts()->load('linkedLogin')
            ->filter(fn ($account) => $account->show_for_all)
            ->values()
            ->map(fn ($account) => [
                ...$account->only(['id', 'title', 'steam_app_id', 'custom_cover_url', 'platform_name']),
                ...$account->codeSummary(),
            ]);

        return response()->json(['games' => $games]);
    }

    public function attachGame(Request $request)
    {
        $request->validate(['account_id' => 'required|integer']);

        $slot = $this->keys->bind($this->licenseKey($request), $request->integer('account_id'));

        return response()->json(['message' => 'Game attached successfully.', 'used_game' => $slot->used_game]);
    }

    public function getAccountDetails(Request $request)
    {
        $key = $this->licenseKey($request);
        $this->keys->ensureUsable($key);
        $slot = $this->slot($request, $key);

        if ($slot) {
            $this->keys->startUsage($key);
        }

        return response()->json([
            'status' => $slot ? 'ok' : 'no_game_attached',
            'store' => [...$key->store->only(['slug', 'store_name']), 'img_url' => $key->store->logoUrl()],
            'account' => $slot?->account->toApiResponse(),
            'key' => [
                ...$key->only(['use_key', 'first_use', 'end_date', 'refresh_get_time', 'max_codes', 'max_accounts']),
                'used_game' => $slot?->used_game,
                'games' => $key->slots->whereNotNull('account_id')->values()->map->only(['account_id', 'used_game']),
            ],
        ]);
    }

    /** login ve type verilmezse ana girişin ilk kodu. */
    public function getCode(Request $request)
    {
        $request->validate(['login' => 'nullable|in:main,linked', 'type' => 'nullable|in:email,totp']);
        $slot = $this->requireSlot($request);
        $login = $request->input('login') ?? 'main';
        $type = $request->input('type') ?? $slot->account->logins()->get($login)?->codeTypes()[0] ?? 'email';

        return response()->json([
            'code' => $this->codes->code($slot, $login, $type, $request->ip()),
            'login' => $login,
            'type' => $type,
            'codes_left' => $slot->codesLeft($login),
        ]);
    }

    // Aşağıdaki ikisi giriş seçtirmez: bu kodu veren ilk girişi kullanır
    public function getGuardCode(Request $request)
    {
        return $this->firstCode($request, 'email');
    }

    public function get2FACode(Request $request)
    {
        return $this->firstCode($request, 'totp');
    }

    private function firstCode(Request $request, string $type)
    {
        $slot = $this->requireSlot($request);

        return response()->json(['code' => $this->codes->code($slot, $slot->account->loginWithCode($type), $type, $request->ip())]);
    }

    private function store(Request $request): Store
    {
        return $request->attributes->get('apiKey')->store;
    }

    // API anahtarı yalnızca kendi mağazasının lisans anahtarlarını görebilir
    private function licenseKey(Request $request): LicenseKey
    {
        $request->validate(['use_key' => 'required|string', 'account_id' => 'nullable|integer']);

        return $this->store($request)->licenseKeys()->firstWhere('use_key', $request->input('use_key'))
            ?? throw new KeyException('Invalid key.', 404);
    }

    /** Birden çok oyunlu anahtarda account_id hangi oyun olduğunu seçer; verilmezse ilk oyun. */
    private function slot(Request $request, LicenseKey $key): ?KeySlot
    {
        $slots = $key->slots()->whereNotNull('account_id');

        return $request->filled('account_id')
            ? $slots->firstWhere('account_id', $request->integer('account_id')) ?? throw new KeyException('Account not found.', 404)
            : $slots->oldest('id')->first();
    }

    private function requireSlot(Request $request): KeySlot
    {
        $key = $this->licenseKey($request);
        $this->keys->ensureUsable($key);

        return $this->slot($request, $key) ?? throw new KeyException('No game is attached to this key yet.', 409);
    }
}
