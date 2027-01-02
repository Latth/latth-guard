{{-- Temaların dev başlığı. Uzun yazıda ve uzun kelimede harfler küçülür. limit: büyük harflerle sığan karakter sayısı --}}
@props(['text', 'limit' => 26, 'word' => 9])

@php $longestWord = max(array_map(mb_strlen(...), preg_split('/[\s-]+/u', $text))); @endphp

<h1 {{ $attributes->class(['hero-title', 'is-long' => mb_strlen($text) > $limit || $longestWord > $word]) }}>{{ $text }}</h1>
