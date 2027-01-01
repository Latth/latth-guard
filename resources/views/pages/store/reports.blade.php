@extends('layouts.panel')

@section('title', __('Reports'))
@section('subtitle', trans_choice('{0} No report is waiting for an answer.|{1} :count report is waiting for an answer.|[2,*] :count reports are waiting for an answer.', $counts[1] + $counts[2]))

@section('content')
    @php
        $urgencies = [1 => null, 2 => 'blue', 3 => 'red'];
        $statuses = [1 => ['yellow', 'bell', __('New')], 2 => ['blue', 'clock', __('In progress')], 3 => ['green', 'check', __('Solved')]];
        $next = [1 => [2, __('Start working'), 'btn-secondary'], 2 => [3, __('Mark as solved'), 'btn-primary'], 3 => [2, __('Reopen'), '']];
        $tabs = collect(['' => __('All'), 1 => __('New'), 2 => __('In progress'), 3 => __('Solved')])->map(fn ($text, $value) => [
            $text.' '.($value === '' ? array_sum($counts) : $counts[$value]),
            route('store.accounts.reports', array_filter(['status' => $value, 'search' => request('search')])),
            (string) request('status') === (string) $value,
        ]);
    @endphp

    @if(array_sum($counts) > 0)
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tabs :label="__('Status')" :items="$tabs" />
            <x-search :label="__('Search reports')" :placeholder="__('Key, text or contact')">
                @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            </x-search>
        </div>
    @endif

    <div class="flex flex-col gap-3.5">
        @forelse($reports as $report)
            <article class="card flex flex-wrap gap-5 md:gap-7">
                <x-cover :account="$report->account" :title="$report->account?->title ?? ''" :titled="false" class="!w-16 shrink-0 self-start !rounded-md" />
                <div class="flex min-w-0 flex-[1_1_300px] flex-col gap-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-chip :tone="$statuses[$report->status][0]" :icon="$statuses[$report->status][1]">{{ $statuses[$report->status][2] }}</x-chip>
                        <x-chip :tone="$urgencies[$report->urgency] ?? null" :icon="$report->urgency === 3 ? 'bolt' : 'flag'">{{ __(\App\Models\AccountReport::URGENCIES[$report->urgency] ?? 'Normal') }}</x-chip>
                        <span class="text-[14.5px] text-muted">{{ \App\Utils\Format::ago($report->created_at) }}</span>
                    </div>
                    <h2 class="display text-xl">{{ $report->problemTitle() ?? __('Other problem') }}</h2>
                    <p class="max-w-[620px] whitespace-pre-line [overflow-wrap:anywhere]">{{ $report->description }}</p>
                    <div class="flex flex-wrap gap-x-5 gap-y-1 text-[14.5px] text-muted">
                        <span>{{ $report->account?->title ?? __('Deleted account') }}@if($report->account), <span class="font-mono text-[13px]">{{ $report->account->username }}</span>@endif</span>
                        @if($report->contact)<span class="[overflow-wrap:anywhere]">{{ __('Contact') }}: {{ $report->contact }}</span>@endif
                        @if($report->purchase_source)<span class="[overflow-wrap:anywhere]">{{ __('Bought from') }}: {{ $report->purchase_source }}</span>@endif
                    </div>
                </div>
                <div class="flex items-start gap-2">
                    @php [$status, $text, $style] = $next[$report->status]; @endphp
                    <form method="POST" action="{{ route('store.update-report-status', [$report, $status]) }}" data-once>@csrf<button type="submit" class="btn {{ $style }}">{{ $text }}</button></form>
                    @if($keyId = $keyIds[$report->use_key] ?? null)
                        <a href="{{ route('store.codes.edit', $keyId) }}" class="icon-btn" aria-label="{{ __('Open the key') }}" title="{{ __('Open the key') }}"><x-icon name="key" /></a>
                    @endif
                </div>
            </article>
        @empty
            <x-empty :title="array_sum($counts) > 0 ? __('No reports found') : __('No reports yet')">{{ __('When a customer reports a problem, you see it here.') }}</x-empty>
        @endforelse
    </div>
    {{ $reports->links() }}
@endsection
