@extends('layouts.panel')

@section('title', __('Languages'))
@section('subtitle', __('Visitors choose one of the languages that are on. You can change every text and add new languages.'))

@section('content')
    <div class="split">
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">{{ __('Languages') }}</caption>
                <thead><tr><th scope="col">{{ __('Language') }}</th><th scope="col">{{ __('Translated') }}</th><th scope="col">{{ __('New visitors') }}</th><th scope="col" class="end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @foreach($languages as $code => $language)
                        <tr>
                            <th scope="row" class="!font-[650]">
                                <a href="{{ route('superadmin.languages.edit', $code) }}" class="link" lang="{{ str_replace('_', '-', $code) }}">{{ $language->name }}</a>
                                <span class="ms-1.5 font-mono text-[12.5px] font-medium text-muted">{{ $code }}</span>
                            </th>
                            <td>
                                <span class="flex items-center gap-2.5">
                                    <span class="bar w-20" aria-hidden="true"><span style="width: {{ $progress[$code] }}%"></span></span>
                                    {{ \App\Utils\Format::percent($progress[$code]) }}
                                </span>
                            </td>
                            <td>
                                @if($service->isDefault($language))
                                    <x-chip tone="green">{{ __('Default') }}</x-chip>
                                @else
                                    <form method="POST" action="{{ route('superadmin.languages.default', $code) }}" data-once>
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="link min-h-11 text-[14.5px]" aria-label="{{ __('Make :name the default', ['name' => $language->name]) }}">{{ __('Make default') }}</button>
                                    </form>
                                @endif
                            </td>
                            <td class="end">
                                <span class="inline-flex items-center gap-2.5">
                                    <x-toggle :action="route('superadmin.languages.toggle', $code)" method="PUT" :on="$language->active" :label="__(':name is on', ['name' => $language->name])" />
                                    <a href="{{ route('superadmin.languages.edit', $code) }}" class="icon-btn" aria-label="{{ __('Edit :name', ['name' => $language->name]) }}" title="{{ __('Edit :name', ['name' => $language->name]) }}"><x-icon name="edit" /></a>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('superadmin.languages.store') }}" class="card flex flex-col gap-4" data-once x-data="{ choice: {{ Js::from(old('choice', array_key_first($suggestions) ?? 'other')) }} }">
            @csrf
            <x-heading :sub="__('Texts you have not translated yet are shown in English.')">{{ __('Add a language') }}</x-heading>
            <x-field :label="__('Language')" name="choice" :options="[...$suggestions, 'other' => __('Another language')]" x-model="choice" />
            <div class="flex flex-col gap-4" x-show="choice === 'other'" x-cloak>
                <x-field :label="__('Language code')" name="language_code" mono maxlength="12" placeholder="pt_BR" autocapitalize="none" spellcheck="false" x-bind:required="choice === 'other'" :hint="__('Two letters, for example nl. Add the country if you need it: pt_BR.')" />
                <x-field :label="__('Name in the menu')" name="language_name" maxlength="60" placeholder="Nederlands" x-bind:required="choice === 'other'" :hint="__('Write it in its own language.')" />
            </div>
            <button type="submit" class="btn btn-primary"><x-icon name="plus" />{{ __('Add') }}</button>
        </form>
    </div>
@endsection
