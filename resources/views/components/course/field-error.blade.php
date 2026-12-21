{{-- The message under a form box when the server refused its answer. --}}
@props(['name'])

@error($name)
    <p role="alert" class="mt-2 border-s-4 border-ruling ps-3 text-sm font-semibold text-ink">{{ $message }}</p>
@enderror
