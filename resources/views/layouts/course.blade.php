@extends('layouts.base')

@section('body')
    <div class="min-h-screen bg-paper text-ink">
        <nav class="relative bg-linen">
            <div class="max-w-4xl mx-auto px-4 py-3 flex items-center justify-between gap-x-6">
                <a href="{{ route('course.landing') }}">
                    <img src="{{ asset('images/course-logo.png') }}" alt="{{ config('app.name') }}" class="h-20 w-auto">
                </a>

                {{-- Source order is the keyboard order: on a phone the icon comes before the
                     links it opens, and the order classes put Sign in to its left. --}}
                <div class="flex items-center gap-x-4 sm:gap-x-5 text-sm font-medium">
                    <button type="button" aria-label="{{ __('course.menu_label') }}" aria-expanded="false" aria-controls="course-menu" class="sm:hidden cursor-pointer p-1 text-oxblood">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div id="course-menu" class="hidden sm:flex absolute sm:static right-4 top-full z-20 w-56 sm:w-auto flex-col sm:flex-row sm:items-center gap-3 sm:gap-x-5 rounded-b-lg sm:rounded-none bg-linen sm:bg-transparent p-4 sm:p-0 shadow-lg sm:shadow-none">
                        <a href="{{ request()->routeIs('course.landing') ? '' : route('course.landing') }}#about-the-method" class="text-oxblood hover:underline">{{ __('course.about_method_link') }}</a>
                        <a href="{{ route('course.contact') }}" class="text-oxblood hover:underline">{{ __('course.contact') }}</a>
                        <a href="{{ route('course.privacy') }}" class="text-oxblood hover:underline">{{ __('course.privacy_link') }}</a>
                        <a href="{{ route('course.accessibility') }}" class="text-oxblood hover:underline">{{ __('course.accessibility_link') }}</a>

                        @auth
                            <span>{{ auth()->user()->name }}</span>
                        @endauth
                    </div>

                    <div class="order-first sm:order-last">
                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="cursor-pointer font-medium text-oxblood hover:underline">{{ __('course.sign_out') }}</button>
                            </form>
                        @else
                            <a href="{{ route('course.signin') }}" class="text-oxblood hover:underline">{{ __('course.sign_in') }}</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>

        {{-- Plain script: Alpine only loads on pages with a Livewire component, and these have none. --}}
        <script>
            (function () {
                var menu = document.getElementById('course-menu');
                var button = document.querySelector('[aria-controls="course-menu"]');

                function setOpen(open) {
                    menu.classList.toggle('hidden', !open);
                    menu.classList.toggle('flex', open);
                    button.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                function isOpen() {
                    return button.getAttribute('aria-expanded') === 'true';
                }

                button.addEventListener('click', function () {
                    setOpen(!isOpen());
                });

                menu.addEventListener('click', function (event) {
                    if (event.target.closest('a')) {
                        setOpen(false);
                    }
                });

                document.addEventListener('click', function (event) {
                    if (isOpen() && !menu.contains(event.target) && !button.contains(event.target)) {
                        setOpen(false);
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && isOpen()) {
                        setOpen(false);
                        button.focus();
                    }
                });
            })();
        </script>

        @if (session('status'))
            <div role="status" class="bg-oxblood text-paper text-sm text-center px-4 py-2">{{ session('status') }}</div>
        @endif

        <main class="max-w-4xl mx-auto px-4">
            @yield('main')
        </main>
    </div>
@endsection
