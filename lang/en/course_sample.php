<?php

// SAMPLE ONLY. Invented content that fills the course screens click-through at
// /screens so the design can be reviewed (docs/spec/course-screens.md). None of
// it is David's: the real units, lessons, exercises and model answers do not
// exist yet. No real page may show anything from this file (MYCOURSE-04).

return [

    'goal' => 'To open a daf on my own and see where each case begins and ends.',

    'streak' => '5',

    // The course path, in order. Titles follow the draft course map; the
    // paragraphs are placeholders.
    'units' => [
        ['title' => 'What the Gemara is teaching', 'about' => 'Sample paragraph: the six kinds of din, and why a case is law.'],
        ['title' => 'Read the case, tell the story', 'about' => 'Sample paragraph: where a case starts and ends, and the story inside it.'],
        ['title' => 'The din type and the act', 'about' => 'Sample paragraph: naming the din and the act it rules on.'],
        ['title' => 'The input conditions', 'about' => 'Sample paragraph: the eight questions that shape a ruling.'],
    ],

    'lessons' => [

        // The first lesson. Its exercises are set by the course design, in
        // lang/en/course.php.
        'intro' => [
            'unit' => 1,
            'number' => 1,
            'title' => 'Sample lesson: welcome to the method',
            'text' => 'Sample text: what this course will ask of you each day, and what you will be able to do at the end of it.',
        ],

        'sample' => [
            'unit' => 3,
            'number' => 3,
            'title' => 'Sample lesson: finding the act',
            'text' => 'Sample text: every din rules on an act. Sometimes the Mishnah names it; sometimes you restate an object as the act done with it.',
            'exercises' => [
                [
                    'type' => 'choice',
                    'question' => 'Sample question: which of these is an act?',
                    'options' => ['Sample option: an ox', 'Sample option: goring', 'Sample option: a field', 'Sample option: Shabbat'],
                    'correct' => 1,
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
