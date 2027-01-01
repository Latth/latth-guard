<?php

namespace App\Http\Controllers;

use App\Models\KeySlot;
use App\Models\Notification;
use App\Models\Store;
use App\Services\MicrosoftMailService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const TOP_GAMES = 8;

    public function __invoke(Request $request, MicrosoftMailService $microsoft)
    {
        $store = $request->user();
        // Zamanlanmış görev gerekmesin diye sayfa gönderildikten sonra burada yapılır
        defer(fn () => $microsoft->keepAlive($store));

        $accounts = $store->sellableAccounts();
        $totalCodes = $store->licenseKeys()->count();
        $totalUsedCodes = $store->licenseKeys()->whereNotNull('first_use')->count();
        $topGames = $this->topGames($store, $accounts);
        $hiddenAccounts = $accounts->where('show_for_all', 0)->count();

        return view('pages.store.dashboard', [
            'user' => $store,
            'totalCodes' => $totalCodes,
            'totalUsedCodes' => $totalUsedCodes,
            'percentageUsedCodes' => $totalCodes > 0 ? $totalUsedCodes / $totalCodes * 100 : 0,
            'codesTakenToday' => $this->slotsWithCode($store, today())->count(),
            'last24Hours' => $this->slotsWithCode($store, now()->subDay())->count(),
            'totalAccounts' => $accounts->count(),
            'hiddenAccounts' => $hiddenAccounts,
            'topGames' => $topGames,
            'notices' => Notification::where('status', 1)->latest()->take(3)->get(),
            'suggestions' => $this->suggestions($topGames, $hiddenAccounts),
            'recentSlots' => $this->slotsWithCode($store)
                ->with(['licenseKey', 'account'])
                ->orderByRaw('COALESCE(last_code_get, rockstar_last_used) DESC')
                ->take(10)
                ->get(),
        ]);
    }

    /** Kod alınmış slotlar; $since verilirse o andan beri. */
    private function slotsWithCode(Store $store, ?Carbon $since = null): Builder
    {
        $since ??= Carbon::createFromTimestamp(0);

        return KeySlot::whereHas('licenseKey', fn ($query) => $query->where('store_id', $store->id))
            ->where(fn ($query) => $query->where('last_code_get', '>=', $since)->orWhere('rockstar_last_used', '>=', $since));
    }

    /** Satış: müşterinin kullanmaya başladığı anahtara bağlı oyun. */
    private function topGames(Store $store, Collection $accounts): Collection
    {
        $sales = KeySlot::whereHas('licenseKey', fn ($query) => $query->where('store_id', $store->id)->whereNotNull('first_use'))
            ->whereNotNull('used_game')
            ->selectRaw('used_game, COUNT(*) as sales')
            ->groupBy('used_game')
            ->orderByDesc('sales')
            ->pluck('sales', 'used_game');

        $total = max(1, $sales->sum());

        return $sales->take(self::TOP_GAMES)->map(fn ($count, $title) => (object) [
            'title' => $title,
            'account' => $accounts->firstWhere('title', $title),
            'sales' => (int) $count,
            'share' => (int) round($count / $total * 100),
        ])->values();
    }

    /**
     * Satış verisinden çıkan kısa öneriler.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string}> ikon, başlık, açıklama, rota
     */
    private function suggestions(Collection $topGames, int $hiddenAccounts): array
    {
        [$first, $second, $third] = [$topGames->get(0), $topGames->get(1), $topGames->get(2)];
        $suggestions = [];

        if ($first) {
            $suggestions[] = ['chart', __('Put :game forward', ['game' => $first->title]), __(':share% of your sales come from this game.', ['share' => $first->share]), 'store.events'];
        }

        if ($second && $third && $second->sales - $third->sales <= 2) {
            $suggestions[] = ['mega', __('Try two campaigns'), __(':first and :second sell almost the same. See which one does better.', ['first' => $second->title, 'second' => $third->title]), 'store.events'];
        } elseif ($second) {
            $suggestions[] = ['mega', __('Offer two games together'), __(':first and :second are your best sellers.', ['first' => $first->title, 'second' => $second->title]), 'store.events'];
        }

        if ($hiddenAccounts > 0) {
            $suggestions[] = ['pad', __('Open more games'), trans_choice(':count account is not open to everyone.|:count accounts are not open to everyone.', $hiddenAccounts), 'store.accounts'];
        }

        return $suggestions ?: [['key', __('Generate your first keys'), __('Suggestions appear here after your first sales.'), 'store.create-codes']];
    }
}
