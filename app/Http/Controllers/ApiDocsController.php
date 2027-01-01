<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

/** docs/api.md dosyasını gösterir; seçili dilde docs/api.{dil}.md varsa onu. */
class ApiDocsController extends Controller
{
    public function __invoke()
    {
        $translated = base_path('docs/api.'.app()->getLocale().'.md');
        $markdown = file_get_contents(is_file($translated) ? $translated : base_path('docs/api.md'));

        return view('pages.api-docs', [
            'html' => Str::markdown(str_replace('https://guard.example.com', url('/'), $markdown), ['html_input' => 'escape']),
        ]);
    }
}
