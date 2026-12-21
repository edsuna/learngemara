@extends('layouts.course')

@section('title', __('course.privacy_heading'))

@section('main')
    <x-course.plain-page>
        <x-course.heading level="h1" size="page">{{ __('course.privacy_heading') }}</x-course.heading>
        <p class="text-sm">{{ __('course.privacy_effective') }}</p>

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
            <x-course.heading size="minor" class="mt-4">{{ __('course.' . $heading) }}</x-course.heading>
            <p class="mt-2">{{ __('course.' . $body) }}</p>

            @if ($body === 'privacy_recipients')
                <p class="mt-2">{{ __('course.privacy_not_sold') }}</p>
            @elseif ($body === 'privacy_under_13')
                <p class="mt-2">{{ __('course.privacy_minors') }}</p>
            @elseif ($body === 'privacy_who' || $body === 'privacy_rights')
                <p class="mt-2"><a href="{{ route('course.contact') }}" class="font-medium text-ink underline">{{ __('course.privacy_contact_link') }}</a></p>
            @endif
        @endforeach
    </x-course.plain-page>
@endsection
