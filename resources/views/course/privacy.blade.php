@extends('layouts.course')

@section('title', __('course.privacy_heading'))

@section('main')
    <article class="py-8 max-w-2xl mx-auto">
        <h1 class="text-3xl font-semibold">{{ __('course.privacy_heading') }}</h1>
        <p class="mt-2 text-sm">{{ __('course.privacy_effective') }}</p>

        @foreach ([
            'privacy_who_heading' => 'privacy_who',
            'privacy_collected_heading' => 'privacy_collected',
            'privacy_required_heading' => 'privacy_required',
            'privacy_recipients_heading' => 'privacy_recipients',
            'privacy_tracking_heading' => 'privacy_tracking',
            'privacy_rights_heading' => 'privacy_rights',
            'privacy_ages_heading' => 'privacy_under_13',
            'privacy_retention_heading' => 'privacy_retention',
            'privacy_changes_heading' => 'privacy_changes',
        ] as $heading => $body)
            <h2 class="mt-8 text-xl font-semibold">{{ __('course.' . $heading) }}</h2>
            <p class="mt-2">{{ __('course.' . $body) }}</p>

            @if ($body === 'privacy_recipients')
                <p class="mt-2">{{ __('course.privacy_not_sold') }}</p>
            @elseif ($body === 'privacy_under_13')
                <p class="mt-2">{{ __('course.privacy_minors') }}</p>
            @elseif ($body === 'privacy_who' || $body === 'privacy_rights')
                <p class="mt-2"><a href="{{ route('course.contact') }}" class="font-medium text-oxblood underline">{{ __('course.privacy_contact_link') }}</a></p>
            @endif
        @endforeach
    </article>
@endsection
