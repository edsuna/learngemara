{{-- The message next to a form box when the server refused its answer: body-size text
     on a tinted panel with a colored edge, so it is easy to see (ENROLL-20). The sign-in
     form keeps its messages in their own bag, so another form on the page never shows
     them. --}}
@props(['name', 'bag' => 'default'])

@error($name, $bag)
    <p role="alert" class="mt-2 rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ $message }}</p>
@enderror
