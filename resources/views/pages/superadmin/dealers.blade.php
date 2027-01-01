@extends('layouts.panel')

@php use App\Utils\Format; @endphp

@section('title', __('Dealers'))
@section('subtitle', __('Share your invite code and approve the applications here. Each code works for one application.'))

@section('content')
    @if($myStore->ref_code)
        @php $link = route('dealer.apply', ['ref' => $myStore->ref_code]); @endphp
        <div class="ticket">
            <div class="ticket-body">
                <div class="mb-1 text-[15px] font-[650]">{{ __('Your invite code') }}</div>
                <div class="font-mono text-3xl font-bold tracking-tight [overflow-wrap:anywhere]">{{ $myStore->ref_code }}</div>
                <div class="mt-2.5 text-[15px] font-[550] [overflow-wrap:anywhere]">{{ $link }}</div>
            </div>
            <div class="ticket-stub">
                <x-copy-button :value="$link" class="btn-ink">{{ __('Copy the link') }}</x-copy-button>
                <form method="POST" action="{{ route('superadmin.dealer.generate-ref') }}" data-confirm="{{ __('Create a new code? The old one stops working.') }}">@csrf<button type="submit" class="min-h-11 w-full text-[15px] font-[680] underline underline-offset-4">{{ __('Create a new code') }}</button></form>
            </div>
        </div>
    @else
        <x-empty :title="__('You have no invite code yet')">
            <form method="POST" action="{{ route('superadmin.dealer.generate-ref') }}" class="mt-3" data-once>@csrf<button type="submit" class="btn btn-primary">{{ __('Create an invite code') }}</button></form>
        </x-empty>
    @endif

    <section class="flex flex-col gap-3.5">
        <x-heading :sub="trans_choice('{0} No application is waiting.|{1} :count application is waiting.|[2,*] :count applications are waiting.', $applications->count())">{{ __('Applications') }}</x-heading>
        @foreach($applications as $application)
            <x-application :application="$application" />
        @endforeach
    </section>

    <section class="flex flex-col gap-3.5">
        <x-heading>{{ __('Your dealers') }}</x-heading>
        @if($dealers->isEmpty())
            <p class="text-muted">{{ __('You have no dealers yet.') }}</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <caption class="sr-only">{{ __('Your dealers') }}</caption>
                    <thead><tr><th scope="col">{{ __('Dealer') }}</th><th scope="col">{{ __('Level') }}</th><th scope="col" class="w-1/3">{{ __('Key quota') }}</th><th scope="col" class="end">{{ __('Details') }}</th></tr></thead>
                    <tbody>
                        @foreach($dealers as $dealer)
                            @php
                                $limit = $dealer->max_generate;
                                $percent = $limit ? min(100, round($dealer->generated_count / $limit * 100)) : ($limit === 0 ? 100 : 0);
                            @endphp
                            <tr>
                                <th scope="row"><x-store-line :store="$dealer" /></th>
                                <td><x-tier :tier="$dealer->tier" /></td>
                                <td class="wide">
                                    @if($limit !== null)<span class="bar mb-1.5" aria-hidden="true"><span class="{{ $percent >= 100 ? '!bg-coral' : '' }}" style="width: {{ $percent }}%"></span></span>@endif
                                    <span class="text-[14.5px]">{{ Format::number($dealer->generated_count) }} / {{ $limit === null ? __('no limit') : Format::number($limit) }}@if($percent >= 100), {{ __('quota is full') }}@endif</span>
                                </td>
                                <td class="end"><a href="{{ route('superadmin.dealers.detail', $dealer) }}" class="link inline-flex min-h-11 items-center font-[650]">{{ __('Manage') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
