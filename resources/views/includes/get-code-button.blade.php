{{-- codeBox içinde: kod hakkı uyarısı ve kodu isteyen düğme --}}
<p x-show="left === 0" x-cloak class="font-[680] text-coral">{{ __('All codes of this login have been used. Contact your seller.') }}</p>
<button type="button" class="btn btn-primary btn-lg" @click="getCode" :disabled="loading || remaining > 0 || left === 0">
    <x-icon name="shield" /><span x-text="loading ? @js(__('Looking for the code…')) : @js(__('Get the code'))">{{ __('Get the code') }}</span>
</button>
