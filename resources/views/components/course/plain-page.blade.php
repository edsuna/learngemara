{{-- The column of a plain page such as privacy or contact (PLAIN-01). --}}
<article data-plain-page {{ $attributes->class('mx-auto flex max-w-prose flex-col gap-4 py-8 text-lg sm:py-14') }}>{{ $slot }}</article>
