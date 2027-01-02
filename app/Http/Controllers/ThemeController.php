<?php

namespace App\Http\Controllers;

use App\Enums\Theme;
use App\Http\Requests\ThemeOptionsRequest;
use App\Services\ThemeService;
use Illuminate\Http\Request;

/** Süper yönetici: sitenin teması ve temaların ayarları. Önizlemeyi mağazalar da kullanır. */
class ThemeController extends Controller
{
    public function __construct(private ThemeService $themes) {}

    /** ?settings=arena, kullanılmayan bir temanın ayarlarını açar. */
    public function index(Request $request)
    {
        $editing = Theme::tryFrom((string) $request->query('settings')) ?? $this->themes->site();

        return view('pages.superadmin.themes', [
            'themes' => Theme::cases(),
            'site' => $this->themes->site(),
            'editing' => $editing,
            'options' => $this->themes->options($editing),
            'storesChoose' => $this->themes->storesChoose(),
        ]);
    }

    public function use(Theme $theme)
    {
        $this->themes->use($theme);

        return redirect()->route('superadmin.themes')->with('success', __('The site now uses the :name theme.', ['name' => $theme->label()]));
    }

    public function updateOptions(ThemeOptionsRequest $request, Theme $theme)
    {
        $this->themes->saveOptions($theme, $request->validated('accent'), $request->boolean('motion', true));

        return back()->with('success', __('Saved.'));
    }

    public function toggleStores()
    {
        $this->themes->letStoresChoose(! $this->themes->storesChoose());

        return back()->with('success', __('Saved.'));
    }

    /** Temayı yalnızca bu oturumda gösterir ve mağazanın kendi sayfasını açar. */
    public function preview(Request $request, Theme $theme)
    {
        $request->session()->put(ThemeService::PREVIEW, $theme->value);

        return redirect()->route('customer.store-landing', $request->user()->slug);
    }

    public function endPreview(Request $request)
    {
        $request->session()->forget(ThemeService::PREVIEW);

        return redirect()->route($request->user()->superadmin ? 'superadmin.themes' : 'store.settings');
    }
}
