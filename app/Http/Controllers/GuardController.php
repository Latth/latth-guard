<?php

namespace App\Http\Controllers;

use App\Exceptions\KeyException;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Services\CodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class GuardController extends Controller
{
    public function getSteamGuard(Request $request, CodeService $codes)
    {
        $slot = $this->findSlot($request);

        return $this->codeResponse($codes->steamGuardCode($slot, $request->ip()), $slot->refresh()->secondsUntilGuardCode());
    }

    public function getRockstarCode(Request $request, CodeService $codes)
    {
        $slot = $this->findSlot($request);

        return $this->codeResponse($codes->rockstarCode($slot, $request->ip()), $slot->refresh()->secondsUntilRockstarCode());
    }

    private function codeResponse(string $code, int $remainingSeconds)
    {
        return response()->json(['code' => $code, 'remaining_seconds' => $remainingSeconds]);
    }

    /** Hesap ekleme formundaki Steam oyun araması. */
    public function steamSearch(Request $request)
    {
        $term = (string) $request->query('term', '');

        if (mb_strlen($term) < 2) {
            return response()->json(['items' => []]);
        }

        try {
            $items = Http::timeout(10)->get('https://store.steampowered.com/api/storesearch/', [
                'term' => $term,
                'l' => 'english',
                'cc' => 'US',
            ])->throw()->json('items') ?? [];
        } catch (Throwable $e) {
            report($e);

            return response()->json(['items' => []]);
        }

        $covers = $this->steamCovers(array_column($items, 'id'));

        return response()->json(['items' => array_map(fn ($item) => [...$item, 'cover' => $covers[$item['id']] ?? null], $items)]);
    }

    /** Yeni oyunların kapağı tahmin edilemeyen bir adreste durur; adresi Steam'den öğrenilir. */
    private function steamCovers(array $ids): array
    {
        try {
            $games = $ids === [] ? [] : Http::timeout(5)->get('https://api.steampowered.com/IStoreBrowseService/GetItems/v1', [
                'input_json' => json_encode([
                    'ids' => array_map(fn ($id) => ['appid' => $id], $ids),
                    'context' => ['language' => 'english', 'country_code' => 'US'],
                    'data_request' => ['include_assets' => true],
                ]),
            ])->throw()->json('response.store_items');
        } catch (Throwable $e) {
            // Kapak isteğe bağlıdır; arama sonuçları yine gösterilir
            report($e);
        }

        return collect($games ?? [])
            ->filter(fn ($game) => isset($game['appid'], $game['assets']['asset_url_format'], $game['assets']['library_capsule']))
            ->mapWithKeys(fn ($game) => [$game['appid'] => 'https://shared.akamai.steamstatic.com/store_item_assets/'
                .str_replace('${FILENAME}', $game['assets']['library_capsule_2x'] ?? $game['assets']['library_capsule'], $game['assets']['asset_url_format'])])
            ->all();
    }

    private function findSlot(Request $request): KeySlot
    {
        $useKey = $request->input('code');
        $key = is_string($useKey) ? LicenseKey::firstWhere('use_key', $useKey) : null;

        return $key?->slots()->find((int) $request->input('slot_id')) ?? throw new KeyException('Invalid key.', 404);
    }
}
