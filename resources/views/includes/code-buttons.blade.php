{{-- codeBox içinde: gelen kodu kopyalama ve kapatma --}}
<button type="button" class="btn btn-primary btn-lg" @click="copy"><x-icon name="copy" /><span x-text="copied ? @js(__('Copied')) : @js(__('Copy the code'))"></span></button>
<button type="button" class="btn btn-lg" @click="code = ''">{{ __('Close') }}</button>
