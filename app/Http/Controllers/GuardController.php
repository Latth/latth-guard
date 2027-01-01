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
            return response()->json(Http::timeout(10)->get('https://store.steampowered.com/api/storesearch/', [
                'term' => $term,
                'l' => 'english',
                'cc' => 'US',
            ])->throw()->json());
        } catch (Throwable $e) {
            report($e);

            return response()->json(['items' => []]);
        }
    }

    private function findSlot(Request $request): KeySlot
    {
        $useKey = $request->input('code');
        $key = is_string($useKey) ? LicenseKey::firstWhere('use_key', $useKey) : null;

        return $key?->slots()->find((int) $request->input('slot_id')) ?? throw new KeyException('Invalid key.', 404);
    }
}
