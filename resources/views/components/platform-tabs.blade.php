{{-- Oyunları platforma göre süzer. x-data="{ platform: '' }" olan bir öğenin içinde kullanılır; tek platform varsa görünmez --}}
@props(['games'])

@php $platforms = $games->map(fn ($game) => $game->serviceName())->unique()->sort()->values(); @endphp

@if($platforms->count() > 1)
    <div role="group" aria-label="{{ __('Platforms') }}" class="platform-tabs">
        <button type="button" class="platform-tab" @click="platform = ''" :aria-pressed="platform === ''" aria-pressed="true">{{ __('All') }}</button>
        @foreach($platforms as $name)
            <button type="button" class="platform-tab" @click="platform = @js($name)" :aria-pressed="platform === @js($name)" aria-pressed="false">{{ $name }}</button>
        @endforeach
    </div>
@endif
