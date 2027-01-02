@extends('layouts.customer', ['brandStore' => $look->isPlain() ? null : $code->store])

@section('title', __('Report a problem'))

@section('content')
    <div class="mx-auto w-full max-w-[1012px]">
        <x-back-link :href="route('customer.account-details', $account ? ['account' => $account->id] : [])">{{ $account?->title ?? __('Account') }}</x-back-link>
        <h1 class="page-title mt-2 mb-7">{{ __('What happened?') }}</h1>

        <div class="grid items-start gap-10 lg:grid-cols-[1fr_300px] lg:gap-12">
            <form method="POST" action="{{ route('customer.report.store') }}" class="flex min-w-0 flex-col gap-8" data-once>
                @csrf
                <input type="hidden" name="account_id" value="{{ $account?->id }}">

                <fieldset>
                    <legend class="display mb-3.5 text-xl">{{ __('What is the problem?') }}</legend>
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        @foreach(\App\Models\AccountReport::PROBLEMS as $id => $problem)
                            <label class="choice"><input type="radio" name="problem_id" value="{{ $id }}" @checked((int) old('problem_id') === $id)>{{ __($problem) }}</label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="display mb-3.5 text-xl">{{ __('How urgent is it?') }}</legend>
                    <div class="grid gap-2.5 sm:grid-cols-3">
                        @foreach(\App\Models\AccountReport::URGENCIES as $value => $label)
                            <label class="choice"><input type="radio" name="urgency" value="{{ $value }}" @checked((int) old('urgency', \App\Models\AccountReport::URGENCY_NORMAL) === $value)>{{ __($label) }}</label>
                        @endforeach
                    </div>
                </fieldset>

                <x-field :label="__('Tell us what happened')" name="description" rows="5" required maxlength="5000" :placeholder="__('What did you do, what did the screen say?')" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field :label="__('How can we reach you?')" name="contact" maxlength="255" :placeholder="__('Email, phone or Discord name')" />
                    <x-field :label="__('Where did you buy the key?')" name="purchase_source" maxlength="255" :placeholder="__('Optional')" />
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn btn-primary btn-lg"><x-icon name="flag" />{{ __('Send') }}</button>
                    <a href="{{ route('customer.account-details') }}" class="btn btn-lg">{{ __('Cancel') }}</a>
                </div>
            </form>

            <aside>
                <div class="card !p-5">
                    @if($account)
                        <div class="flex items-center gap-4">
                            <x-cover :account="$account" :titled="false" class="!w-[74px] shrink-0 !rounded-md" />
                            <div><strong class="display text-lg">{{ $account->title }}</strong><div class="text-[14.5px] text-muted">{{ $code->store->store_name }}</div></div>
                        </div>
                    @endif
                    <div class="{{ $account ? 'mt-4 border-t border-line pt-3.5' : '' }}">
                        <div class="mb-1 text-sm text-muted">{{ __('Key') }}</div>
                        <x-key-text :value="$code->use_key" />
                    </div>
                </div>
                <p class="mx-1 mt-3.5 text-[14.5px] text-muted">{{ __('These details are sent to the store with your report.') }}</p>
            </aside>
        </div>
    </div>
@endsection
