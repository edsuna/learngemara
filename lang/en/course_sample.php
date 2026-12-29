<?php

// SAMPLE ONLY. Invented content that fills the course screens click-through at
// /screens so the design can be reviewed (docs/spec/course-screens.md). None of
// it is David's: the real lessons, exercises and model answers do not exist yet.
// No real page may show anything from this file (MYCOURSE-04).

return [

    'goal' => 'To open a daf on my own and see where each case begins and ends.',

    'streak' => '5',

    // The video on the sample lessons, as a YouTube video ID: David Suna's own public
    // "How to Learn Gemara Short Overview". It stands in for the two-minute lesson
    // videos, which do not exist yet.
    'video' => '0BSgkiV3wVE',

    // The name in the click-through's signed-in top bar (SCREENS-08).
    'student_name' => 'Sample student',

    // The 25 lessons of the course page (2026-12-22). Numbered, with no invented
    // titles: the real titles are David's.
    'lesson_title' => 'Sample lesson :number',
    'lesson_about' => 'Sample paragraph: what this lesson covers.',

    'lessons' => [

        // The first lesson. Its questions are set by the course design, in
        // lang/en/course.php.
        'intro' => [
            'number' => 1,
            'title' => 'Sample lesson: welcome to the method',
            'text' => 'Sample text: what this course will ask of you each day, and what you will be able to do at the end of it.',
        ],

        // The lesson the student is at on the sample course page.
        'sample' => [
            'number' => 8,
            'title' => 'Sample lesson: finding the act',
            'text' => 'Sample text: every din rules on an act. Sometimes the Mishnah names it; sometimes you restate an object as the act done with it.',
            'exercises' => [
                [
                    'type' => 'choice',
                    'question' => 'Sample question: which of these is an act?',
                    'options' => ['Sample option: an ox', 'Sample option: goring', 'Sample option: a field', 'Sample option: Shabbat'],
                    'correct' => 1,
                    // What the sample review shows as picked.
                    'sample_picked' => 1,
                ],
                [
                    'type' => 'short',
                    'question' => 'Sample question: name the act in this case in a few words.',
                    'sample_answer' => 'Sample answer: carrying out',
                    'model_answer' => 'Sample model answer: carrying an object out of the house',
                ],
                [
                    'type' => 'long',
                    'question' => 'Sample question: in your own words, why does the din depend on the act?',
                    'sample_answer' => 'Sample answer: because the ruling is about what the person did.',
                    'model_answer' => 'Sample model answer: a din is a ruling on an act; change the act and the ruling may change with it.',
                ],
            ],
        ],

    ],

];
