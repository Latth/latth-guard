{{-- İşlem sonucu. Form hataları alanın altında da görünür. --}}
@if(session('success'))
    <p class="flex items-center gap-2.5 rounded-lg bg-[#1d3b31] px-4 py-3 font-semibold text-mint" role="status"><x-icon name="check" />{{ session('success') }}</p>
@endif
@if($message = session('error') ?? $errors->first())
    <p class="flex items-center gap-2.5 rounded-lg bg-[#42292a] px-4 py-3 font-semibold text-coral" role="alert"><x-icon name="flag" />{{ $message }}</p>
@endif
