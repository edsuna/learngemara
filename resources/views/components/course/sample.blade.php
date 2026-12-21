{{-- The mark on every course screens click-through page (SCREENS-01): it says the
     content is sample, and tells search engines to leave the page alone. --}}
@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

<p data-sample class="mt-6 inline-flex rounded-mark bg-act px-3 py-1 text-sm font-semibold text-ink">{{ __('course.sample_mark') }}</p>
