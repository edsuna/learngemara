@extends('layouts.course')

@section('title', __('course.intake_heading'))

@section('main')
    <section class="py-8 max-w-2xl mx-auto">
        <h1 class="text-3xl font-semibold">{{ __('course.intake_heading') }}</h1>

        <form method="POST" action="{{ route('course.enroll.store') }}" class="mt-6 space-y-6">
            @csrf

            <div>
                <label for="goal" class="block font-medium">{{ __('course.goal_label') }}</label>
                <textarea id="goal" name="goal" rows="4" maxlength="1000" class="mt-2 w-full rounded-field border border-ink bg-card p-3">{{ old('goal') }}</textarea>
                @error('goal')
                    <p role="alert" class="mt-2 border-l-4 border-ruling pl-3 text-sm font-semibold text-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="age" class="block font-medium">{{ __('course.age_label') }}</label>
                <input id="age" name="age" type="number" value="{{ old('age') }}" class="mt-2 w-32 rounded-field border border-ink bg-card p-3">
                @error('age')
                    <p role="alert" class="mt-2 border-l-4 border-ruling pl-3 text-sm font-semibold text-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="life_stage" class="block font-medium">{{ __('course.stage_label') }}</label>
                <input id="life_stage" name="life_stage" type="text" maxlength="100" value="{{ old('life_stage') }}" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                @error('life_stage')
                    <p role="alert" class="mt-2 border-l-4 border-ruling pl-3 text-sm font-semibold text-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="flex items-start gap-3">
                    <input name="pledge" type="checkbox" value="1" required @checked(old('pledge')) class="mt-1 h-5 w-5 shrink-0">
                    <span>{{ __('course.pledge_label') }}</span>
                </label>
                @error('pledge')
                    <p role="alert" class="mt-2 border-l-4 border-ruling pl-3 text-sm font-semibold text-ink">{{ $message }}</p>
                @enderror
            </div>

            <p class="rounded-field bg-wash p-4 text-sm">
                {{ __('course.intake_notice') }}
                <a href="{{ route('course.privacy') }}" class="font-medium text-ink underline">{{ __('course.notice_link') }}</a>
            </p>

            <x-course.button type="submit" class="w-full sm:w-auto">{{ __('course.intake_submit') }}</x-course.button>
        </form>
    </section>
@endsection
