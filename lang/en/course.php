<?php

// Draft wording for the course pages, for David to edit. No HTML here: this file
// is plain text, and the templates decide how it looks. Anything in [square
// brackets] still needs filling in before the link is shared with students. The
// privacy, contact and accessibility wording needs a lawyer's review.

return [

    'page_title' => 'The Analytic Skillset Course',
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
    'enroll_heading' => 'Enroll',
    'enroll_welcome' => 'Welcome to the free online course. Please fill in the form below to enroll.',
    'have_account' => 'Already have an account?',
    'sign_in_instead' => 'Sign in to enroll',
    'google_button' => 'Continue with Google',
    'or_email' => 'Or create your account with your email:',
    'name_label' => 'Your name',
    'email_label' => 'Email',
    'password_label' => 'Password (at least 8 characters)',
    'password_confirmation_label' => 'Confirm your password',

    // Signing in on the course
    'signin_heading' => 'Sign in',
    'signin_welcome' => 'Welcome back. Sign in to continue with the course.',
    'signin_or_email' => 'Or sign in with your email:',
    'signin_password_label' => 'Password',
    'remember_label' => 'Keep me signed in',
    'forgot_password' => 'Forgot your password?',
    'no_account' => 'No account yet?',
    'signin_failed' => 'That email and password do not match an account.',
    'signin_google_account' => 'This account signs in with Google. Use Continue with Google, or reset your password to set one.',
    'signin_password_required' => 'Please enter your password.',

    'goal_label' => 'In your own words, what do you hope to get out of this course? (optional)',
    'stage_label' => 'Your stage of life (optional)',
    'pledge_label' => 'I will treat the teachers, the other students and the text with kavod. I will keep my questions and comments respectful, and I understand that I may lose access to the course\'s shared spaces if I do not.',
    'intake_submit' => 'Enroll',
    'intake_notice' => 'We ask for this so we can run the course and understand who it serves. The pledge is required to enroll. Your goal and stage of life are optional. David Suna runs this site and keeps this data. It is stored with our hosting provider and is not sold or shared for advertising. You can see or correct your data at any time.',
    'register_notice' => 'We ask for this to create and run your account. All of it is required for an account, or you can use Google instead. David Suna runs this site and keeps this data. It is stored with our hosting provider and is not sold or shared for advertising. You can see or correct your data at any time.',
    'enroll_notice' => 'We ask for this to create your account, run the course and understand who it serves. Your name, your email and a password, or Google, are required for an account, and the pledge is required to enroll. Your goal and stage of life are optional. David Suna runs this site and keeps this data. It is stored with our hosting provider and is not sold or shared for advertising. You can see or correct your data at any time.',
    'notice_link' => 'Read our Privacy Policy.',

    'goal_too_long' => 'Please keep your goal to 1000 characters.',
    'stage_too_long' => 'Please keep your stage of life to 100 characters.',
    'pledge_required' => 'Please accept the pledge to enroll.',
    'name_required' => 'Please enter your name.',
    'name_too_long' => 'Please keep your name to 255 characters.',
    'email_invalid' => 'Please enter your email address.',
    'email_taken' => 'An account with this email already exists. Please sign in to enroll.',
    'password_too_short' => 'Please choose a password of at least 8 characters.',
    'passwords_differ' => 'The two passwords do not match.',

    'my_course_heading' => 'You\'re enrolled.',
    'my_course_body' => 'Your first lesson will open here soon.',
    'my_course_how' => 'Twenty lessons, about twenty minutes a day. Each one is a short video, the same lesson as text, and a few exercises.',
    'my_course_goal_label' => 'What you hope to get out of the course',
    'start_lesson_1' => 'Start lesson 1',
    'continue_lesson' => 'Continue today\'s lesson',
    'path_heading' => 'Your course',
    'unit_done' => 'Done',
    'unit_current' => 'You are here',
    'unit_ahead' => 'Ahead',
    'open_unit' => 'Open',
    'streak' => ':count day streak',

    // A lesson, its exercises and their feedback
    'lesson_place' => 'Unit :unit · Lesson :lesson',
    'lesson_text_heading' => 'Read it as text',
    'video_empty' => 'The video will appear here.',
    'start_exercises' => 'Start the exercises',
    'exercise_step' => ':current of :total',
    'back' => 'Back',
    'next' => 'Next',
    'submit_answers' => 'Submit and see feedback',
    'answer_right' => 'Right',
    'answer_wrong' => 'Not quite',
    'your_answer' => 'Your answer',
    'model_answer' => 'Model answer',
    'feedback_heading' => 'Feedback',
    'lesson_done' => 'Lesson done.',
    'back_to_course' => 'Back to my course',

    // The first lesson is an introduction (meeting 2026-12-15).
    'intro_comfort_question' => 'How comfortable do you feel analyzing a case in Gemara?',
    'intro_comfort_options' => ['Not yet', 'A little', 'Fairly', 'Very'],
    'intro_sugya_question' => 'Which sugya would you like to work on?',

    // The finished page
    'finished_heading' => 'Finished.',
    'finished_line' => 'You have learned to read a case, name its din and act, and find what shapes the ruling.',
    'finished_closer' => 'Do you feel closer to what you hoped for when you began?',
    'finished_tool_heading' => 'One more thing: the tool',
    'open_tool' => 'Open the tool',

    // The course screens click-through (docs/spec/course-screens.md). Shown only
    // when the setting is on, never on a real page.
    'sample_mark' => 'Sample: for reviewing the design',
    'screens_heading' => 'Course screens',
    'screens_intro' => 'Every course screen, filled with sample content. Nothing you do here is saved.',
    'screens_real_heading' => 'Pages as they are',
    'screens_list' => [
        'not_started' => 'My course, before the first lesson',
        'no_goal' => 'My course, before the first lesson, no goal written',
        'in_progress' => 'My course, in progress',
        'intro' => 'The first lesson',
        'intro_exercise' => 'The first lesson, exercise :number',
        'intro_feedback' => 'The first lesson, feedback',
        'sample' => 'A later lesson',
        'sample_exercise' => 'A later lesson, exercise :number',
        'feedback' => 'Feedback',
        'finished' => 'Finished',
    ],

    // Privacy policy
    'privacy_heading' => 'Privacy Policy',
    'privacy_effective' => 'Effective date: [date]',
    'privacy_who_heading' => 'Who we are',
    'privacy_who' => 'David Suna runs this site and is responsible for your data. [Postal address, if required.]',
    'privacy_contact_link' => 'Reach us through our contact page.',
    'privacy_collected_heading' => 'What we collect and why',
    'privacy_collected' => 'Your name and email, for your account. Your password, stored encrypted, if you sign up with email. Your Google account ID, if you sign in with Google. Your goal, stage of life and the date you accepted the pledge, to run the course and understand who it serves. The cases you create, to provide the tool. A cookie that keeps you signed in.',
    'privacy_required_heading' => 'What is required',
    'privacy_required' => 'An account requires your name, your email, and either a password or Google. Enrolling requires the pledge. Your goal and stage of life are optional. Without the required items you cannot create an account or enroll, but the public pages stay open to you.',
    'privacy_recipients_heading' => 'Who receives your data',
    'privacy_recipients' => 'Our hosting provider, [name and country], stores it. Google receives what is needed for sign-in, only if you sign in with Google. YouTube may collect data when a page shows one of its videos.',
    'privacy_not_sold' => 'We do not sell your data or share it for advertising.',
    'privacy_tracking_heading' => 'Tracking',
    'privacy_tracking' => 'We use no advertising or analytics tools and do not track you across other sites, so we do not act on Do Not Track signals. Third parties do not collect your activity here, except YouTube when a page shows one of its videos.',
    'privacy_rights_heading' => 'Your rights',
    'privacy_rights' => 'You can see the data we hold about you, and ask us to correct or delete it. Write to us in Hebrew or English.',
    'privacy_ages_heading' => 'Ages',
    'privacy_under_13' => 'This site is not for children under 13. If we learn that a user is under 13, we delete their data.',
    'privacy_minors' => 'If you are under 18, you can ask us to remove anything you posted here. Removal may be incomplete if others have copied it. [Parent approval for under 18s: awaiting legal review.]',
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
