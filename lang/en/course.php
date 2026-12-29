<?php

// Draft wording for the course pages, for David to edit. No HTML here: this file
// is plain text, and the templates decide how it looks. Anything in [square
// brackets] still needs filling in before the link is shared with students. The
// privacy, contact and accessibility wording needs a lawyer's review.

return [

    // Avigail, 2026-12-24: "Let's call it How to Learn Gemara." (COURSE-22)
    'page_title' => 'How to Learn Gemara',
    'meta_description' => 'A free course. Learn to analyze a case in Gemara the way an expert does.',

    // The headline, and the words in it that carry the highlight mark. The marked
    // words must appear in the headline exactly, or the headline shows unmarked.
    'promise' => 'Learn to analyze a case in Gemara the way an expert does.',
    'promise_mark' => 'the way an expert does.',
    'supporting' => 'A free five-week course. A couple of minutes a day builds the first skills you need to learn Gemara on your own.',

    // The round badge beside the headline.
    'badge' => 'Free · Five weeks · 2 min a day',

    'enroll' => 'Enroll, it\'s free',
    'go_to_my_course' => 'Go to my course',
    'use_tool' => 'Use the tool',
    'example_case' => 'See a real analyzed case, no account needed',

    'how_heading' => 'How it works',
    'point_1' => 'Watch 2 minutes a day.',
    'point_2' => 'Practice on real cases until the skill is yours.',
    'point_3' => 'Keep using it.',
    'point_3_more' => 'These are the first building blocks, and they stay with you in all your learning.',

    // Words inside the three pictures. They are decoration and are not read aloud.
    // The last choice is the one shown as the right answer.
    'picture_video_at' => '0:48',
    'picture_video_length' => '2:00',
    'picture_practice_case' => 'מצא פירות מפוזרין… הרי אלו שלו',
    'picture_practice_question' => 'Which words are the ruling?',
    'picture_practice_choices' => ['מצא פירות', 'מפוזרין', 'הרי אלו שלו'],

    'about_method_heading' => 'About the method',
    'about_method_body' => 'Every case in Gemara has a structure: an act, a ruling, and the conditions it depends on, like who, when, where and how. This course teaches you to see that structure and lay it out yourself, one case at a time, until it becomes the way you read.',

    // Questions and answers. The page shows however many pairs are listed here, in
    // this order, with the first one open. DRAFT ANSWERS: placeholders until the
    // final wording arrives.
    'faq_heading' => 'Questions & answers',
    'faq' => [
        ['q' => 'Is it really free?', 'a' => 'Yes. The course is free.'],
        ['q' => 'How much time does it take?', 'a' => 'A couple of minutes a day, for about five weeks. Each day has a short video and a little practice.'],
        ['q' => 'What if I never learned Gemara before?', 'a' => 'You can start here. The course is designed for beginners and experts alike. It teaches one skill at a time, step by step, in a way that is easy to pick up.'],
        ['q' => 'What if I have a lot of experience learning Gemara?', 'a' => 'It is for you too. Analyzing a case is a skill anyone can learn, and the course teaches it in a smart, systematic way that sharpens the learning you already do.'],
        ['q' => 'What is the tool?', 'a' => 'A website where you lay out a case from the Gemara: the act, the ruling and the conditions it depends on. You practice with it during the course and can keep using it afterward.'],
        ['q' => 'Do I need an account?', 'a' => 'Not to look. You can see a real analyzed case with no account. You need an account to enroll and to save cases of your own.'],
    ],

    // The closing line, and the words in it that carry the highlight mark.
    'closing' => 'Start analyzing Gemara like an expert.',
    'closing_mark' => 'like an expert.',

    'footer_name' => 'How to Learn Gemara',

    'sign_in' => 'Sign in',
    'sign_out' => 'Sign out',
    'about_method_link' => 'About the method',
    'contact' => 'Contact',
    'privacy_link' => 'Privacy',
    'accessibility_link' => 'Accessibility',
    'menu_label' => 'Menu',

    // Enrolling
    'enroll_heading' => 'Enroll in the free Gemara course',
    'enroll_welcome' => 'Create an account to begin learning and save your progress.',
    'google_button' => 'Continue with Google',
    // Avigail's words in the meeting of 2026-12-22 [01:02:29].
    'or_email' => 'or sign up with your email',
    'have_account' => 'Already have an account?',
    'name_label' => 'Your name',
    'email_label' => 'Email',
    'password_label' => 'Password (at least 8 characters)',
    'password_confirmation_label' => 'Confirm your password',
    // The sign-up form's password, with room for the Show switch beside it (Avigail,
    // 2026-12-29, ENROLL-51). The reset screen keeps password_label.
    'password_label_short' => 'Password (8+ characters)',
    'password_show' => 'Show',
    'password_hide' => 'Hide',
    'password_show_label' => 'Show password',

    // Signing in on the course
    'signin_heading' => 'Sign in',
    'signin_welcome' => 'Welcome back. Sign in to your account.',
    'signin_or_email' => 'Or sign in with your email:',
    'signin_password_label' => 'Password',
    'remember_label' => 'Keep me signed in',
    'forgot_password' => 'Forgot your password?',
    'no_account' => 'No account yet?',
    'enroll_for_free' => 'Enroll for free',
    'signin_failed' => 'We couldn\'t sign you in. Please check your email and password and try again.',
    'signin_google_account' => 'This account signs in with Google. Use Continue with Google, or reset your password to set one.',
    'signin_password_required' => 'Please enter your password.',
    // The pop-up's close button, for a screen reader (SIGNIN-18).
    'close_label' => 'Close',

    // Resetting a password on the course (docs/spec/course-reset.md)
    'reset_heading' => 'Reset your password',
    'reset_intro' => 'Enter the email you signed up with, and we will email you a link to set a new password.',
    'reset_send' => 'Email me a link',
    // The same answer for every email (RESET-02).
    'reset_sent' => 'If an account uses this email, we have sent it a link to set a new password. The link works for 60 minutes.',
    'reset_new_heading' => 'Set a new password',
    'reset_save' => 'Save new password',
    'reset_done' => 'Your password has been changed.',
    'reset_link_invalid' => 'This link has expired or was already used. Ask for a new one.',
    'reset_ask_again' => 'Ask for a new link',

    'stage_label' => 'Your stage of life (optional)',
    // The codes are what is stored; only these words are shown (ENROLL-07).
    'stage_options' => [
        'student' => 'Student',
        'working' => 'Working',
        'retired' => 'Retired',
        'other' => 'Other',
    ],
    'stage_other_label' => 'In your own words (optional)',
    'pledge_label' => 'I will treat the teachers, the other students and the text with kavod. I will keep my questions and comments respectful, and I understand that I may lose access to the course\'s shared spaces if I do not.',
    'pledge_required_mark' => '(Required)',
    'intake_submit' => 'Enroll',
    'register_notice' => 'We ask for this to create and run your account. All of it is required for an account, or you can use Google instead. David Suna runs this site and keeps this data. It is stored with our hosting provider and is not sold or shared for advertising. You can see or correct your data at any time.',
    // The one line about data on the enroll page (Avigail, 2026-12-22; PRIVACY-07).
    'data_line' => 'We do not sell your data or share it for advertising.',
    'notice_link' => 'Read our Privacy Policy.',

    'stage_too_long' => 'Please keep your stage of life to 100 characters.',
    'stage_invalid' => 'Please choose one of the stages listed.',
    'pledge_required' => 'Please accept the pledge to enroll.',
    'name_required' => 'Please enter your name.',
    'name_too_long' => 'Please keep your name to 255 characters.',
    'email_invalid' => 'Please enter your email address.',
    'email_taken' => 'An account with this email already exists. Sign in instead.',
    'password_too_short' => 'Please choose a password of at least 8 characters.',
    'passwords_differ' => 'The two passwords do not match.',

    'my_course_heading' => 'You\'re enrolled.',
    'my_course_started_heading' => 'My course',
    'my_course_body' => 'Your first lesson will open here soon.',
    // The landing page's terms (Avigail, 2026-12-22). No number of lessons until David sets it.
    'my_course_how' => 'Each day: a two-minute video, the same lesson as text if you prefer, then you practice.',
    'my_course_link' => 'My course',
    // The big button (David, 2026-12-22).
    'start_course' => 'Start',
    'continue_lesson' => 'Continue learning',
    // The list of lessons (meeting 2026-12-22). No "Done": a watched lesson has Review.
    'path_heading' => 'Your course',
    'lessons_label' => 'Your lessons, in order. Scroll to see them all.',
    'lesson_current' => 'You are here',
    'open_lesson' => 'Open',
    'review_lesson' => 'Review',
    'do_exercises' => 'Do the exercises',
    'practice' => 'Practice',
    'streak' => ':count-day streak',

    // A lesson, its exercises and the review of the answers
    // No unit while the course has one (2026-12-22).
    'lesson_place' => 'Lesson :lesson',
    'lesson_intro' => 'Watch the video or read the lesson, then try the exercises.',
    'lesson_text_heading' => 'Read it as text',
    'video_empty' => 'The video will appear here.',
    'start_exercises' => 'Start the exercises',
    // Layout two's end screen, on the video. "Exercises", never "homework" (2026-12-23).
    'go_to_exercises' => 'Go to the exercises',
    'rewatch' => 'Rewatch',
    'exercise_step' => 'Question :current of :total',
    'back' => 'Back',
    'next' => 'Next',
    'submit_answers' => 'Submit and review your answers',
    'answer_right' => 'Correct',
    'answer_wrong' => 'Not quite',
    'right_option' => 'The answer: :option',
    // A written answer is not graded, so it is never called correct.
    'result_answered' => 'Answered',
    'your_answer' => 'Your answer',
    'model_answer' => 'Example answer',
    'feedback_heading' => 'Review your answers',
    'lesson_done' => 'Lesson complete!',
    'back_to_course' => 'Back to my course',

    // The first lesson (meetings 2026-12-15 and 2026-12-22). Stage of life and the
    // pledge use the enroll page's wording keys. The comfort wording stays as it is
    // for now (Avigail, 2026-12-23).
    'intro_comfort_question' => 'How comfortable do you feel analyzing a case in Gemara?',
    'intro_comfort_options' => ['Not yet', 'A little', 'Fairly', 'Very'],
    'intro_sugya_question' => 'Is there a sugya you\'re particularly interested in? (optional)',
    'intro_sugya_example' => 'For example: Moed Katan, daf bet, amud alef',
    'intro_goal_question' => 'What would you like to get out of this course? (optional)',
    'intro_pledge_heading' => 'Our pledge',
    'intro_goal_note' => 'We\'ll show you this again at the end of the course, so you can see your own progress.',

    // The finished page
    'finished_heading' => 'You\'ve completed the course!',
    'finished_line' => 'You worked through every unit: reading a case, naming its din and its act, and finding what shapes the ruling.',
    'finished_goal_label' => 'When you began, you wrote:',
    'finished_closer' => 'Do you feel closer to it now?',
    'finished_tool_heading' => 'Put what you\'ve learned into practice',
    'open_tool' => 'Open the tool',

    // The course screens click-through (docs/spec/course-screens.md). Shown only
    // when the setting is on, never on a real page.
    'sample_mark' => 'Sample: for reviewing the design',
    'screens_heading' => 'Course screens',
    'screens_intro' => 'Every course screen, filled with sample content. Nothing you do here is saved.',
    'screens_real_heading' => 'Pages as they are',
    'screens_list' => [
        'not_started' => 'Course page, before the first lesson',
        'in_progress' => 'Course page, in progress',
        'watched' => 'Course page, lesson watched, exercises not done',
        'lesson' => 'Lesson',
        'lesson_ended' => 'Lesson, end of the video',
        'intro_exercise' => 'First lesson, question :number',
        'intro_feedback' => 'First lesson, lesson complete',
        'sample_exercise' => 'Lesson, question :number',
        'sample_right' => 'Lesson, question 1, the correct answer picked',
        'sample_wrong' => 'Lesson, question 1, a wrong answer picked',
        'feedback' => 'Lesson, review your answers',
        'finished' => 'Course completed, with a goal written',
        'finished_no_goal' => 'Course completed, no goal written',
    ],

    // Privacy policy
    'privacy_heading' => 'Privacy Policy',
    'privacy_effective' => 'Effective date: [date]',
    'privacy_who_heading' => 'Who we are',
    'privacy_who' => 'David Suna runs this site and is responsible for your data. [Postal address, if required.]',
    'privacy_contact_link' => 'Reach us through our contact page.',
    'privacy_collected_heading' => 'What we collect and why',
    'privacy_collected' => 'Your name and email, for your account. Your password, stored encrypted, if you sign up with email. Your Google account ID, if you sign in with Google. In the first lesson, your stage of life, your goal and the date you accepted the pledge, to run the course and understand who it serves. The cases you create, to provide the tool. A cookie that keeps you signed in.',
    'privacy_required_heading' => 'What is required',
    'privacy_required' => 'An account requires your name, your email, and either a password or Google. Finishing the first lesson requires the pledge. Your goal and stage of life are optional. Without the required items you cannot create an account or enroll, but the public pages stay open to you.',
    'privacy_recipients_heading' => 'Who receives your data',
    'privacy_recipients' => 'Our hosting provider, [name and country], stores it. Google receives what is needed for sign-in, only if you sign in with Google. YouTube may collect data when a page shows one of its videos.',
    'privacy_not_sold' => 'We do not sell your data or share it for advertising.',
    'privacy_tracking_heading' => 'Tracking',
    'privacy_tracking' => 'We use no advertising or analytics tools and do not track you across other sites, so we do not act on Do Not Track signals. Third parties do not collect your activity here, except YouTube when a page shows one of its videos.',
    'privacy_rights_heading' => 'Your rights',
    'privacy_rights' => 'You can see the data we hold about you, and ask us to correct or delete it. Write to us in Hebrew or English.',
    'privacy_ages_heading' => 'Ages',
    'privacy_under_13' => 'This site is not for children under 13.',
    'privacy_minors' => 'If you are under 18, you can ask us to remove anything you posted here. Removal may be incomplete if others have copied it.',
    'privacy_retention_heading' => 'How long we keep it',
    'privacy_retention' => 'We keep your data while your account exists, and delete it when you ask. We use reasonable protections, but no system is perfectly secure.',
    'privacy_changes_heading' => 'Changes to this policy',
    'privacy_changes' => 'We post any new version here with a new date, and email enrolled students if a change is significant.',

    // Contact
    'contact_heading' => 'Contact us',
    'contact_who' => 'You can reach David Suna at:',
    'contact_no_address' => 'Our contact address will appear here soon.',
    'contact_purposes' => 'Write to us about the course, the tool, your privacy, or anything hard to use on this site. You can also ask to see, correct or delete your data. We answer in Hebrew or English.',

    // Accessibility statement. Claim only what is true: see ACCESS-03.
    'access_heading' => 'Accessibility statement',
    'access_intro' => 'We want everyone to be able to learn here.',
    'access_measures' => 'The course pages use clear headings, text descriptions for images, and readable color contrast. They work on phones and computers, and their links and buttons can be reached with a keyboard.',
    'access_not_reviewed' => 'The sign-in and registration pages are older and have not been reviewed. We have not yet had a formal accessibility audit.',
    'access_contact' => 'If something is hard to use, tell us and we will help:',
    'access_updated' => 'Last updated: [date]',

];
