@extends('layouts.course')

@section('title', __('course.screens_heading'))

@section('main')
    @php
        $list = __('course.screens_list');
        $screens = [
            [$list['not_started'], route('course.screens.my-course', 'not-started')],
            [$list['in_progress'], route('course.screens.my-course', 'in-progress')],
            [$list['intro'], route('course.screens.lesson', 'intro')],
            [__('course.screens_list.intro_exercise', ['number' => 1]), route('course.screens.exercise', ['intro', 1])],
            [__('course.screens_list.intro_exercise', ['number' => 2]), route('course.screens.exercise', ['intro', 2])],
            [__('course.screens_list.intro_exercise', ['number' => 3]), route('course.screens.exercise', ['intro', 3])],
            [$list['intro_feedback'], route('course.screens.feedback', 'intro')],
            [$list['sample'], route('course.screens.lesson', 'sample')],
            [__('course.screens_list.sample_exercise', ['number' => 1]), route('course.screens.exercise', ['sample', 1])],
            [$list['sample_right'], route('course.screens.exercise', ['sample', 1, 'picked' => 1])],
            [$list['sample_wrong'], route('course.screens.exercise', ['sample', 1, 'picked' => 0])],
            [__('course.screens_list.sample_exercise', ['number' => 2]), route('course.screens.exercise', ['sample', 2])],
            [__('course.screens_list.sample_exercise', ['number' => 3]), route('course.screens.exercise', ['sample', 3])],
            [$list['feedback'], route('course.screens.feedback', 'sample')],
            [$list['finished'], route('course.screens.finished')],
            [$list['finished_no_goal'], route('course.screens.finished', 'no-goal')],
        ];
        $real = [
            [__('course.page_title'), route('course.landing')],
            [__('course.enroll_heading'), route('course.enroll')],
            [__('course.sign_in'), route('course.signin')],
            [__('course.privacy_link'), route('course.privacy')],
            [__('course.contact'), route('course.contact')],
            [__('course.accessibility_link'), route('course.accessibility')],
        ];
        $link = 'inline-flex min-h-11 items-center gap-2 font-semibold underline underline-offset-4';
    @endphp

    <x-course.plain-page>
        <x-course.sample />
        <x-course.heading level="h1" size="page">{{ __('course.screens_heading') }}</x-course.heading>
        <p>{{ __('course.screens_intro') }}</p>

        <ul class="flex flex-col">
            @foreach ($screens as [$label, $url])
                <li><a href="{{ $url }}" @if ($loop->first) data-main-action @endif class="{{ $link }}">{{ $label }}<x-course.arrow /></a></li>
            @endforeach
        </ul>

        <x-course.heading size="minor" class="mt-6">{{ __('course.screens_real_heading') }}</x-course.heading>
        <ul class="flex flex-col">
            @foreach ($real as [$label, $url])
                <li><a href="{{ $url }}" class="{{ $link }}">{{ $label }}</a></li>
            @endforeach
        </ul>
    </x-course.plain-page>
@endsection
