@extends('layouts.course')

@section('title', __('course.intake_heading'))

@section('main')
    <section class="py-8 max-w-2xl mx-auto">
        <h1 class="text-3xl font-semibold">{{ __('course.intake_heading') }}</h1>

        <form method="POST" action="{{ route('course.enroll.store') }}" class="mt-6 space-y-6">
            @csrf

            <div>
                <label for="goal" class="block font-medium">{{ __('course.goal_label') }}</label>
                <textarea id="goal" name="goal" rows="4" maxlength="1000" class="mt-2 w-full rounded-lg border border-oak bg-white p-3">{{ old('goal') }}</textarea>
                @error('goal')
                    <p role="alert" class="mt-2 text-sm font-medium text-oxblood">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="age" class="block font-medium">{{ __('course.age_label') }}</label>
                <input id="age" name="age" type="number" value="{{ old('age') }}" class="mt-2 w-32 rounded-lg border border-oak bg-white p-3">
                @error('age')
                    <p role="alert" class="mt-2 text-sm font-medium text-oxblood">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="life_stage" class="block font-medium">{{ __('course.stage_label') }}</label>
                <input id="life_stage" name="life_stage" type="text" maxlength="100" value="{{ old('life_stage') }}" class="mt-2 w-full rounded-lg border border-oak bg-white p-3">
                @error('life_stage')
                    <p role="alert" class="mt-2 text-sm font-medium text-oxblood">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="flex items-start gap-3">
                    <input name="pledge" type="checkbox" value="1" required @checked(old('pledge')) class="mt-1 h-5 w-5 shrink-0">
                    <span>{{ __('course.pledge_label') }}</span>
                </label>
                @error('pledge')
                    <p role="alert" class="mt-2 text-sm font-medium text-oxblood">{{ $message }}</p>
                @enderror
            </div>

            <p class="rounded-lg bg-linen p-4 text-sm">
                {{ __('course.intake_notice') }}
                <a href="{{ route('course.privacy') }}" class="font-medium text-oxblood underline">{{ __('course.notice_link') }}</a>
            </p>

            <button type="submit" class="w-full sm:w-auto cursor-pointer rounded-lg bg-oxblood px-8 py-3 font-semibold text-paper hover:opacity-90">{{ __('course.intake_submit') }}</button>
        </form>
    </section>
@endsection
