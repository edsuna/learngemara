@extends('layouts.base')

@section('body')
    @php
        // route() builds on the current host, so the tool link needs the tool's address put on it.
        $toolAddress = config('course.tool_url') . route('gemara_cases.create', [], false);
    @endphp

    <div data-course class="flex min-h-screen flex-col bg-paper font-body text-ink">
        <nav class="relative">
            <div class="mx-auto flex max-w-page items-center justify-between gap-x-6 px-4 py-4 sm:px-6">
                <a href="{{ route('course.landing') }}">
                    <img src="{{ asset('images/course-logo.png') }}" alt="{{ config('app.name') }}" class="h-16 w-auto sm:h-20">
                </a>

                {{-- Source order is the keyboard order: on a phone the icon comes before the
                     links it opens, and the order classes put Sign in to its left. --}}
                <div class="flex items-center gap-x-3 font-medium sm:gap-x-5">
                    <button type="button" aria-label="{{ __('course.menu_label') }}" aria-expanded="false" aria-controls="course-menu" class="cursor-pointer p-2 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink sm:hidden">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    {{-- Contact, Privacy and Accessibility live in the footer (COURSE-16). --}}
                    <div id="course-menu" class="absolute right-4 top-full z-20 hidden w-60 flex-col gap-1 rounded-field border-2 border-ink bg-paper p-3 shadow-card sm:static sm:flex sm:w-auto sm:flex-row sm:items-center sm:gap-x-5 sm:rounded-none sm:border-0 sm:bg-transparent sm:p-0 sm:shadow-none">
                        <a href="{{ request()->routeIs('course.landing') ? '' : route('course.landing') }}#about-the-method" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">{{ __('course.about_method_link') }}</a>
                        <a href="{{ $toolAddress }}" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">{{ __('course.use_tool') }}</a>

                        @auth
                            <span class="inline-flex min-h-11 items-center">{{ auth()->user()->name }}</span>
                        @endauth
                    </div>

                    <div class="order-first sm:order-last">
                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-course.button type="submit" variant="outline" size="small">{{ __('course.sign_out') }}</x-course.button>
                            </form>
                        @else
                            {{-- Carries this page, so signing in returns here (SIGNIN-02). --}}
                            <x-course.button :href="route('course.signin', ['from' => '/' . ltrim(request()->path(), '/')])" variant="outline" size="small">{{ __('course.sign_in') }}</x-course.button>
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
            <div role="status" class="bg-ink px-4 py-2 text-center text-sm text-card">{{ session('status') }}</div>
        @endif

        <main class="mx-auto w-full max-w-page flex-1 px-4 sm:px-6">
            @yield('main')
        </main>

        <footer class="mx-auto flex w-full max-w-page flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 pb-8 pt-6 text-sm sm:px-6">
            <span data-footer-name class="font-display font-bold">{{ __('course.footer_name') }}</span>
            <ul class="flex flex-wrap gap-x-5">
                <li><a href="{{ route('course.contact') }}" class="inline-flex min-h-11 items-center underline underline-offset-4">{{ __('course.contact') }}</a></li>
                <li><a href="{{ route('course.privacy') }}" class="inline-flex min-h-11 items-center underline underline-offset-4">{{ __('course.privacy_link') }}</a></li>
                <li><a href="{{ route('course.accessibility') }}" class="inline-flex min-h-11 items-center underline underline-offset-4">{{ __('course.accessibility_link') }}</a></li>
            </ul>
        </footer>
    </div>
@endsection
