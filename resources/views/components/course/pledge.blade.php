{{-- The pledge, the first lesson's last question (LESSON-06), moved from the enroll page
     with its wording. The student must tick it to finish the lesson. --}}
@props(['name' => 'pledge'])

<label class="flex cursor-pointer items-start gap-3 rounded-field border-2 border-ink px-4 py-3 has-checked:bg-card">
    <input type="checkbox" name="{{ $name }}" value="1" required class="mt-1 size-5 shrink-0 accent-ink">
    <span>{{ __('course.pledge_label') }} <strong>{{ __('course.pledge_required_mark') }}</strong></span>
</label>
