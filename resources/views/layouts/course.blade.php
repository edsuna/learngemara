@extends('layouts.base')

@section('body')
    @php
        // route() builds on the current host, so the tool link needs the tool's address put on it.
        $toolAddress = config('course.tool_url') . route('gemara_cases.create', [], false);
        // The page a "Sign in" here comes back to.
        $herePath = '/' . ltrim(request()->path(), '/');
        // The sign-in pop-up, for a guest on a real course page: not on the sign-in page
        // itself and not on the click-through (SIGNIN-21).
        $signInPopUp = auth()->guest() && empty($sampleStudent)
            && ! request()->routeIs('course.signin') && ! request()->routeIs('course.screens.*');
        // The Enroll pop-up beside it, except on the enroll page, whose form is the page
        // (ENROLL-47). After a refused sign-up in it, the first box with a problem (ENROLL-44).
        $enrollPopUp = $signInPopUp && ! request()->routeIs('course.enroll');
        $enrollBag = $errors->getBag('enroll');
        // My course, for the click-through's sample student or an enrolled student who is
        // signed in. With it, on a phone My course sits next to the logo and Sign out
        // moves into the menu (COURSE-15); on a computer the bar is as it was.
        $myCourseUrl = ! empty($sampleStudent)
            ? route('course.screens.my-course', 'in-progress')
            : (auth()->user()?->enrollment ? route('course.my') : null);
        $enrollFocus = old('via') === 'dialog'
            ? collect(['name', 'email', 'password'])->first(fn ($box) => $enrollBag->has($box))
            : null;
    @endphp

    <div data-course class="flex min-h-screen flex-col bg-paper font-body text-ink">
        {{-- On a phone the top row has no room for the streak, so the bar grows and the
             streak sits under it (LESSON-07). --}}
        <nav @class(['relative', 'pb-12 sm:pb-0' => ! empty($streak)])>
            <div class="mx-auto flex max-w-page items-center justify-between gap-x-6 px-4 py-4 sm:px-6">
                <a href="{{ route('course.landing') }}">
                    <img src="{{ asset('images/course-logo.png') }}" alt="{{ config('app.name') }}" class="h-16 w-auto sm:h-20">
                </a>

                {{-- Source order is the keyboard order: on a phone the icon comes before the
                     links it opens, and the order classes put Sign in to its left. --}}
                <div class="flex items-center gap-x-3 font-medium sm:gap-x-5">
                    @if ($myCourseUrl)
                        <x-course.button :href="$myCourseUrl" variant="outline" size="small" data-my-course-phone :aria-current="request()->routeIs('course.my') ? 'page' : null" class="sm:hidden">{{ __('course.my_course_link') }}</x-course.button>
                    @endif
                    <button type="button" aria-label="{{ __('course.menu_label') }}" aria-expanded="false" aria-controls="course-menu" class="cursor-pointer p-2 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink sm:hidden">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    {{-- Contact, Privacy and Accessibility live in the footer (COURSE-16). --}}
                    <div id="course-menu" class="absolute right-4 top-full z-20 hidden w-60 flex-col gap-1 rounded-field border-2 border-ink bg-paper p-3 shadow-card sm:static sm:flex sm:w-auto sm:flex-row sm:items-center sm:gap-x-5 sm:rounded-none sm:border-0 sm:bg-transparent sm:p-0 sm:shadow-none">
                        {{-- My course, for an enrolled student who is signed in (MYCOURSE-07). The
                             click-through's student screens show the signed-in bar with a sample
                             name, and My course stays in the click-through (SCREENS-08). --}}
                        @if (! empty($sampleStudent))
                            <a href="{{ route('course.screens.my-course', 'in-progress') }}" data-preview-my-course class="hidden min-h-11 items-center font-semibold underline-offset-4 hover:underline sm:inline-flex">{{ __('course.my_course_link') }}</a>
                        @elseif (auth()->user()?->enrollment)
                            <a href="{{ route('course.my') }}" @if (request()->routeIs('course.my')) aria-current="page" @endif class="hidden min-h-11 items-center font-semibold underline-offset-4 hover:underline sm:inline-flex">{{ __('course.my_course_link') }}</a>
                        @endif
                        <a href="{{ request()->routeIs('course.landing') ? '' : route('course.landing') }}#about-the-method" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">{{ __('course.about_method_link') }}</a>
                        <a href="{{ $toolAddress }}" class="inline-flex min-h-11 items-center underline-offset-4 hover:underline">{{ __('course.use_tool') }}</a>

                        @auth
                            <span class="inline-flex min-h-11 items-center">{{ auth()->user()->name }}</span>
                        @elseif (! empty($sampleStudent))
                            <span data-preview-student class="inline-flex min-h-11 flex-col items-start justify-center gap-0.5">{{ __('course_sample.student_name') }} <span data-preview-tag class="rounded-mark bg-act px-2 text-xs font-semibold text-ink">{{ __('course.sample_mark') }}</span></span>
                        @endauth

                        {{-- Sign out, last in the menu, for anyone who has My course: inside the
                             menu on a phone, at the end of the bar on a computer (COURSE-15). --}}
                        @if ($myCourseUrl)
                            @auth
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-course.button type="submit" variant="outline" size="small">{{ __('course.sign_out') }}</x-course.button>
                                </form>
                            @else
                                {{-- Sends nothing: nobody is signed in to the click-through. --}}
                                <x-course.button variant="outline" size="small" data-preview-sign-out>{{ __('course.sign_out') }}</x-course.button>
                            @endauth
                        @endif
                    </div>

                    {{-- The student's streak, on the course screens that have one (LESSON-07). --}}
                    @if (! empty($streak))
                        <span data-streak class="absolute bottom-2 start-4 inline-flex min-h-9 items-center whitespace-nowrap rounded-button bg-act px-3 text-sm font-semibold text-ink sm:static sm:order-first sm:min-h-11 sm:px-4">{{ __('course.streak', ['count' => $streak]) }}</span>
                    @endif

                    {{-- Sign in and Enroll for a visitor; Sign out for someone signed in who has
                         no My course. --}}
                    @unless ($myCourseUrl)
                    <div class="order-first flex items-center gap-x-2 sm:order-last sm:gap-x-3">
                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-course.button type="submit" variant="outline" size="small">{{ __('course.sign_out') }}</x-course.button>
                            </form>
                        @elseif (! request()->routeIs('course.signin'))
                            {{-- Opens the pop-up; without a script it is the link to the sign-in page,
                                 carrying this page so signing in returns here (SIGNIN-02, SIGNIN-20).
                                 Not shown on the sign-in page itself (SIGNIN-17). --}}
                            <x-course.button :href="route('course.signin', ['from' => $herePath])" :data-signin-open="$signInPopUp" variant="outline" size="small">{{ __('course.sign_in') }}</x-course.button>
                        @endauth

                        {{-- Enroll, for a visitor who is not signed in, beside Sign in; not on the
                             enroll page itself. It opens the Enroll pop-up where there is one
                             (COURSE-26, ENROLL-40). --}}
                        @if (auth()->guest() && empty($sampleStudent) && ! request()->routeIs('course.enroll'))
                            <x-course.button :href="route('course.enroll')" :data-enroll-open="$enrollPopUp" size="small">{{ __('course.enroll_top') }}</x-course.button>
                        @endif
                    </div>
                    @endunless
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

        @if ($signInPopUp)
            <x-course.signin-dialog :from="$herePath" />
            @if ($enrollPopUp)
                <x-course.enroll-dialog :from="$herePath" :focus="$enrollFocus" />
            @endif

            {{-- Plain script, as the menu's. Two pop-ups, sign in and Enroll, each the browser's
                 own dialog. Every data-signin-open and data-enroll-open opens its pop-up instead of
                 leaving the page; from inside the other pop-up it switches, without leaving the
                 page. The cursor goes to the new pop-up's first box, and when the last one closes,
                 back to the button on the page that first opened them (SIGNIN-18, ENROLL-42).
                 After a refusal the pop-up opens again; the reload has replaced its first opener,
                 so the cursor returns to the page's first Enroll button, or to Sign in
                 (SIGNIN-19, ENROLL-44). On the enroll page, which has no Enroll pop-up, "Enroll
                 for free" closes the sign-in pop-up and puts the cursor in the page's name box
                 (ENROLL-47). Signing in by way of Enroll returns to My course, and the email typed
                 in Enroll is carried over (ENROLL-43, ENROLL-49). --}}
            <script>
                (function () {
                    // The Enroll button, dimmed until every box is right (ENROLL-52). It stays
                    // pressable: pressed early it sends nothing, puts the cursor in the first box
                    // that needs something and shows that box's message. The server still checks.
                    document.querySelectorAll('[data-enroll-submit]').forEach(function (submit) {
                        var form = submit.closest('form');
                        var box = function (name) {
                            return form.querySelector('[name="' + name + '"]');
                        };
                        // Each problem: its message, and the box the cursor goes to.
                        function problems() {
                            var found = [];
                            if (!box('name').value.trim()) found.push(['name', 'name']);
                            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(box('email').value.trim())) found.push(['email', 'email']);
                            if (box('password').value.length < 8) {
                                found.push(['password', 'password']);
                            } else if (box('password_confirmation').value !== box('password').value) {
                                found.push(['confirm', 'password']);
                            }
                            return found;
                        }
                        function refresh() {
                            var found = problems();
                            var open = found.map(function (problem) { return problem[0]; });
                            submit.dataset.ready = found.length ? 'false' : 'true';
                            // A message shown by an early press goes once its box is right.
                            form.querySelectorAll('[data-client-error]').forEach(function (message) {
                                if (open.indexOf(message.dataset.clientError) === -1) {
                                    message.hidden = true;
                                }
                            });
                        }
                        form.addEventListener('input', refresh);
                        form.addEventListener('change', refresh);
                        form.addEventListener('submit', function (event) {
                            var found = problems();
                            if (!found.length) {
                                return;
                            }
                            event.preventDefault();
                            var key = found[0][0];
                            form.querySelectorAll('[data-client-error]').forEach(function (message) {
                                message.hidden = message.dataset.clientError !== key;
                            });
                            // The server's own message for that box would say the same: one at a time.
                            var field = form.querySelector('[data-field="' + found[0][1] + '"]');
                            field.querySelectorAll('[role="alert"]:not([data-client-error])').forEach(function (old) {
                                old.hidden = true;
                            });
                            box(found[0][1]).focus();
                        });
                        refresh();
                    });

                    // The password's Show switch (ENROLL-51): shown only now that a script runs.
                    // It changes only what is on the screen; sending the form puts the dots back.
                    document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
                        var boxes = toggle.getAttribute('aria-controls').split(' ').map(function (id) {
                            return document.getElementById(id);
                        });
                        function setShown(shown) {
                            boxes.forEach(function (box) {
                                box.type = shown ? 'text' : 'password';
                            });
                            toggle.setAttribute('aria-pressed', shown ? 'true' : 'false');
                            toggle.textContent = shown ? toggle.dataset.hide : toggle.dataset.show;
                        }
                        toggle.hidden = false;
                        toggle.addEventListener('click', function () {
                            setShown(toggle.getAttribute('aria-pressed') !== 'true');
                        });
                        toggle.closest('form').addEventListener('submit', function (event) {
                            // Only when the form really goes: an early press keeps what is shown.
                            if (!event.defaultPrevented) {
                                setShown(false);
                            }
                        });
                    });

                    var signIn = document.querySelector('[data-signin-dialog]');
                    var enroll = document.querySelector('[data-enroll-dialog]');
                    var signInFrom = signIn.querySelector('input[name="from"]');
                    var pageFrom = signInFrom.value;
                    var opener = null;

                    function isOpen(dialog) {
                        return dialog && dialog.open;
                    }

                    function show(dialog, from) {
                        var other = dialog === signIn ? enroll : signIn;
                        if (from && !from.closest('dialog')) {
                            opener = from;
                        }
                        if (isOpen(other)) {
                            other.close();
                        }
                        dialog.showModal();
                        // The first box with a problem after a refusal, otherwise the first box.
                        (dialog.querySelector('[autofocus]') || dialog.querySelector(dialog === signIn ? '[data-signin-first]' : '[data-enroll-first]')).focus();
                    }

                    document.querySelectorAll('[data-signin-open]').forEach(function (link) {
                        link.addEventListener('click', function (event) {
                            event.preventDefault();
                            var fromEnroll = !!(enroll && enroll.contains(link));
                            signInFrom.value = fromEnroll ? '/my-course' : pageFrom;
                            if (fromEnroll) {
                                var typed = enroll.querySelector('input[name="email"]').value;
                                var box = signIn.querySelector('input[name="email"]');
                                if (typed && !box.value) {
                                    box.value = typed;
                                }
                            }
                            show(signIn, link);
                        });
                    });

                    document.querySelectorAll('[data-enroll-open]').forEach(function (link) {
                        link.addEventListener('click', function (event) {
                            event.preventDefault();
                            if (enroll) {
                                show(enroll, link);
                                return;
                            }
                            // The enroll page: its own form is right here. Closing returns the
                            // cursor to the opener, so the name box becomes the opener.
                            opener = document.querySelector('main [data-enroll-first]') || opener;
                            signIn.close();
                        });
                    });

                    [signIn, enroll].forEach(function (dialog) {
                        if (!dialog) {
                            return;
                        }
                        dialog.querySelector('[data-dialog-close]').addEventListener('click', function () {
                            dialog.close();
                        });
                        dialog.addEventListener('close', function () {
                            // A switch has already opened the other one: the cursor stays there.
                            if (!isOpen(signIn) && !isOpen(enroll) && opener && !opener.closest('dialog')) {
                                opener.focus();
                            }
                        });
                    });

                    var topBarSignIn = document.querySelector('nav [data-signin-open]');
                    if (enroll && 'openOnLoad' in enroll.dataset) {
                        opener = document.querySelector('main [data-enroll-open]') || topBarSignIn;
                        show(enroll, null);
                    } else if ('openOnLoad' in signIn.dataset) {
                        opener = topBarSignIn;
                        show(signIn, null);
                    }
                })();
            </script>
        @endif

        {{-- The course page's list of lessons opens at the lesson the student is at, by
             scrolling its own box, never the page (MYCOURSE-08). --}}
        @if (! empty($lessons))
        <script>
            (function () {
                var box = document.querySelector('[data-lessons]');
                var here = box && box.querySelector('[data-here]');
                if (here) {
                    box.scrollTop = here.offsetTop;
                }
            })();
        </script>
        @endif

        {{-- A lesson's YouTube video (LESSON-13). YouTube's player script tells the page
             each change of the player's state: 0 is ended, 1 is playing. When the video
             ends, the panel under it shows; when it plays again, the panel hides. With no
             script, or with YouTube out of reach, the panel never shows and the page works
             as it is. Asked for only on a page that has a lesson video. --}}
        @if (! empty($lesson['video']))
        <script>
            (function () {
                var frame = document.querySelector('[data-youtube-player]');
                var panel = document.querySelector('[data-video-end]');
                if (!frame || !panel) {
                    return;
                }

                var recorded = false;

                // The one place "watched" will be sent to the server from, once lessons are
                // stored (David's tables come first). It sends nothing yet.
                function recordWatched() {
                }

                function onStateChange(event) {
                    if (event.data === 0) {
                        panel.hidden = false;
                        if (!recorded) {
                            recorded = true;
                            recordWatched();
                        }
                    } else if (event.data === 1) {
                        panel.hidden = true;
                    }
                }

                var earlier = window.onYouTubeIframeAPIReady;
                window.onYouTubeIframeAPIReady = function () {
                    if (typeof earlier === 'function') {
                        earlier();
                    }
                    new YT.Player(frame, { events: { onStateChange: onStateChange } });
                };

                var script = document.createElement('script');
                script.src = 'https://www.youtube.com/iframe_api';
                document.head.appendChild(script);
            })();
        </script>
        @endif
    </div>
@endsection
