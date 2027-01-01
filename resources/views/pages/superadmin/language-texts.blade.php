@extends('layouts.panel')

@php
    use App\Http\Controllers\LanguageController;
    use App\Services\LanguageService;
    use App\Utils\Format;
    use Illuminate\Support\HtmlString;

    $code = $language->code;
    $tab = fn (string $name, string $text) => ["{$text} (".Format::number($counts[$name]).')', route('superadmin.languages.edit', [$code, ...array_filter(['show' => $name === 'all' ? null : $name, 'search' => $search])]), $show === $name];
@endphp

@section('title', __('Edit :name', ['name' => $language->name]))
@section('subtitle', $language->isShipped() ? __('Leave a text empty to bring back the original. Updates do not erase your changes.') : __('Texts you have not translated yet are shown in English.'))

@section('actions')
    <x-back-link :href="route('superadmin.languages')">{{ __('Languages') }}</x-back-link>
@endsection

@section('content')
    <div class="split">
        <div class="flex flex-col gap-5">
            <x-tabs :label="__('Status')" :items="[$tab('all', __('All')), $tab('missing', __('Not translated')), $tab('changed', __('Changed by you'))]" />
            <x-search :label="__('Search texts')" :placeholder="__('English text or its translation')">
                @if($show !== 'all')<input type="hidden" name="show" value="{{ $show }}">@endif
            </x-search>

            @if($texts->isEmpty())
                <x-empty :title="$show === 'missing' && $search === '' ? __('Everything is translated') : __('No texts found')">{{ $show === 'missing' && $search === '' ? __('There is nothing left to do here.') : __('Change the search or the filter.') }}</x-empty>
            @else
                <form method="POST" action="{{ route('superadmin.languages.update', $code) }}" class="flex flex-col gap-5" data-once>
                    @csrf
                    @method('PUT')
                    <div class="card flex flex-col gap-6">
                        @foreach($texts as $key => $english)
                            @php
                                $parts = LanguageService::placeholders($english);
                                $hints = array_filter([
                                    $parts ? __('Keep unchanged: :parts', ['parts' => implode(' ', $parts)]) : null,
                                    str_contains($english, '|') ? __('A vertical bar separates the forms for one and for many.') : null,
                                ]);
                                $text = $translations[$key] ?? '';
                            @endphp
                            <div class="relative">
                                <x-field :label="new HtmlString('<bdi>'.e($english).'</bdi>')" class="[field-sizing:content]" :name="LanguageController::field($key)" :value="$text" :rows="min(5, 1 + intdiv(mb_strlen(max($english, $text)), 70))" maxlength="2000" dir="auto" :lang="str_replace('_', '-', $code)" :hint="$hints ? implode(' · ', $hints) : null" />
                                @isset($changes[$key])
                                    <p class="mt-1.5 text-[13.5px] text-brass">{{ __('Changed by you') }}</p>
                                @endisset
                            </div>
                        @endforeach
                    </div>
                    <div class="sticky bottom-0 z-10 flex flex-wrap items-center gap-4 border-t border-line bg-ground py-4">
                        <button type="submit" class="btn btn-primary btn-lg">{{ __('Save') }}</button>
                        <p class="text-[14.5px] text-muted">{{ __('Saves the texts on this page.') }}</p>
                    </div>
                </form>
                {{ $texts->links() }}
            @endif
        </div>

        <div class="flex flex-col gap-6">
            <section class="card flex flex-col gap-4">
                <x-heading :sub="__('Download the file, translate it on your computer and load it back. Only the texts in the file change.')">{{ __('Language file') }}</x-heading>
                <a href="{{ route('superadmin.languages.download', $code) }}" class="btn btn-secondary"><x-icon name="down" />{{ __('Download :file', ['file' => $code.'.json']) }}</a>
                <form method="POST" action="{{ route('superadmin.languages.upload', $code) }}" enctype="multipart/form-data" class="flex flex-col gap-3" data-once>
                    @csrf
                    <x-field :label="__('Load a file')" name="file" type="file" accept=".json,application/json" required />
                    <button type="submit" class="btn"><x-icon name="file" />{{ __('Load the file') }}</button>
                </form>
            </section>

            <form method="POST" action="{{ route('superadmin.languages.rename', $code) }}" class="card flex flex-col gap-4" data-once>
                @csrf
                @method('PUT')
                <x-field :label="__('Name in the menu')" name="language_name" :value="$language->name" required maxlength="60" />
                <button type="submit" class="btn">{{ __('Save the name') }}</button>
            </form>

            @if(! $language->isShipped())
                <x-delete-button :action="route('superadmin.languages.delete', $code)" label="" :confirm="__('Delete :name with all its texts? This cannot be undone.', ['name' => $language->name])">{{ __('Delete the language') }}</x-delete-button>
            @elseif($counts['changed'] > 0)
                <x-delete-button :action="route('superadmin.languages.delete', $code)" label="" :confirm="__('Bring back the original texts of :name? Your changes are deleted.', ['name' => $language->name])">{{ __('Bring back the original texts') }}</x-delete-button>
            @endif
        </div>
    </div>
@endsection
