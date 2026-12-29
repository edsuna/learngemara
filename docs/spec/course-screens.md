# Course screens

The screens a student sees inside the course, after enrolling: the course page, a lesson with its
exercises and the review of the answers, and the finished page. The plain pages (privacy, contact,
accessibility) take the same look.

Atara designed the landing page. She has not yet designed these screens, so they are built from the
landing page's own named colors, fonts, corner shapes and shared parts (see `course-landing.md`,
The look). She reviews them once they can be seen. The structure comes from the wireframes made for
her on 2026-08-23, as changed by the meetings since:

- Exercises come one at a time, "Question 1 of 3", with back and next. The review of the answers
  is its own screen after submit (2026-08-25).
- The finished page does not mention a program head (2026-08-25).
- The goal. Avigail, 2026-12-22: "In the first class fills in the goal, and the last class echoes
  it back to you." The goal is asked in the first lesson, not on the enroll page or the course page,
  and the finished page shows it back. This replaces the 2026-08-25 decision that the finished page
  does not quote the goal back.
- Time. Avigail, 2026-12-22: "The movie is supposed to be 2 minutes a day, and then you practice."
  The course page says the same as the landing page, and that line states no number of lessons.
- The review of 2026-12-27 (ChatGPT's brief, approved by Avigail; items 6, 7, 9 and 10): a line above
  the lesson list counts the lessons completed out of the lessons listed; on a phone a signed-in
  student has My course next to the logo and Sign out in the menu; the first lesson's button reads
  "Get started" and a sentence introduces its questions; and Review your answers shows the picked
  answer, drops the "Answered" mark and opens with a sentence. The brief's wording is used exactly.
- The wireframes' Home screen is not built (Avigail, 2026-12-21).

The meeting of David and Avigail on 2026-12-22 (notes in
`learngemara-docs/product/meetings/2026-12-22/notes.md`, times below point into its transcript),
with Avigail's rulings of 2026-12-23, changed these screens again:

- The course is one unit of 25 lessons: five weeks, five days a week [00:25:27]. While there is one
  unit, no screen names a unit [00:36:10].
- Students take the lessons in order. A later lesson is shown with its paragraph but cannot be
  opened until the student reaches it; the student need not finish the exercises or wait a day to
  go on [00:28:22–00:29:08]. This replaces "nothing is locked, later units can be opened"
  (2026-08-25, confirmed 2026-12-21).
- The video is large, and the video and the text are no longer side by side [00:38:29–00:39:09]. The
  text sits under the video (Avigail, 2026-12-23). The meeting left David a choice of two layouts
  for the button to the exercises [00:39:58–00:40:54]; on 2026-12-24 Avigail combined them into one
  (see A lesson), so there is no layout left to choose.
- The first lesson asks the stage of life and holds the pledge, both moved from the enroll page
  [01:01:48] (the pledge: Avigail, 2026-12-23).
- The review of the answers uses fewer and smaller words, with a mark that shows at a glance that
  an answer is right and that the student is done [00:55:35–00:56:30].
- The finished page is reached only signed in, so it never offers Sign in [01:04:37].

The words follow one vocabulary, from a first-time reader's review that Avigail accepted on
2026-12-22, as changed in the meeting: "Question 1 of 3", "Correct", "Review your answers",
"Example answer", "Lesson complete!", "You are here" for the lesson the student is at, "Review" for a
lesson already watched, "Open" for the one to watch next, "Do the exercises", and "Practice" once
they are done. A finished lesson has no "Done" label [00:29:22]. "Exercises" is the one word for
them: nowhere "homework". The wording is in `lang/en/course.php`, and David may still edit it.

Lessons, lesson paragraphs, exercises, example answers and videos are David's content and do not
exist yet. Until they do, the click-through is filled from sample data, marked as sample. Real
pages never show sample data. Nothing here is stored.

## The click-through

`/screens` on the course address lists every screen and every state, and each one opens without
signing in. It is for reviewing the design. It exists only when the setting `course.screens` is on.
It is off unless set, and it stays off on the live site. Turning it on for the course dev site, so
David and Atara can see the screens, is Avigail's decision, by her word. With it off the address
answers not found.

Because it may then be reachable by anyone, every click-through page tells search engines not to
index it, and every click-through screen carries a visible "sample" mark, so nobody takes a sample
lesson for David's.

The states are: the course page before the first lesson, in progress, and with the current lesson
watched and its exercises not done; a lesson, and the same lesson at the end of the video; the first lesson's questions and the end of the first lesson; a lesson's exercises,
with a multiple-choice exercise also shown with the correct answer picked and with a wrong one
picked; the review of the answers; and the finished page with a goal and without one. One lesson
screen stands for every lesson: the first lesson looks the same as the others [00:36:45].

Every course screen but the click-through list is one a student sees only signed in. So on those
screens the click-through's top bar shows the signed-in look: a sample name, My course and Sign out,
where Sign out does nothing. My course there opens the click-through's course page in progress,
never the real course page, which would send a reviewer who is not signed in to sign in. The sample
name carries the sample mark, so nobody takes it for a real account. Real pages keep their top bar exactly as it is: a person who is not signed in sees Sign in.

The click-through and the real pages use the same templates. Each template takes one fixed set of
data. A real page fills it from the database, the click-through from the sample data. Neither the
click-through nor its forms read or write the database: the click-through stores nothing of its
own. A visitor's session is the one exception, as on every page: where sessions are kept in the
database, opening any page writes the visitor's session row.

The click-through is not one of the pages the accessibility statement promises, but its templates
are the real pages' templates, so the statement's checks are run on it. A fault found there is a
fault in the page.

Sign in and the enroll page are not part of this specification. The click-through links to them as
they are.

## The course page

`/my-course` (see `enrollment.md`, My course). Before the first lesson its heading welcomes the
student as enrolled; once they have started, the heading is "My course". It says how the course
runs, in the landing page's terms: a two-minute video a day, then practice. Its one action is Start
before the first lesson and Continue learning after [00:34:41–00:35:29]. It goes where Open on the
lesson the student is at goes, or to that lesson's exercises when the lesson was watched and its
exercises were not done [00:33:45]. Until the first lesson exists, the real page shows instead the
line that the first lesson will open there soon; the click-through shows the button. The course page
shows no goal.

Beside it, or below it on a phone, is the list of lessons, in order. Above the list one line says
how many lessons are completed out of all the lessons listed, such as "7 of 25 completed". A lesson
counts once it is watched. The numbers are counted from the list, so the real page shows the real
total, and shows no line while it has no lessons. Before the student starts,
"You are here" is on the first lesson [00:26:34]. The page before the first lesson and the page in
progress differ only in the marked lesson and the big button [00:33:16].

Each lesson is one compact box, with Open, Review and the exercises button on the title's line, not
on a row of their own:

| Lesson | Shows | Buttons |
|---|---|---|
| Watched | its title only, in a shorter box | Review, and Do the exercises, or Practice once its exercises are done |
| The one the student is at, not watched | "You are here", its title and paragraph | Open |
| The one the student is at, watched, exercises not done | "You are here", its title | Review, Do the exercises |
| The next one, when the lesson the student is at was watched | its title and paragraph | Open |
| Any later one | its title and paragraph | none: it cannot be opened |

Pressing Open on the next lesson moves "You are here" to it [00:32:04]. The click-through stores
nothing, so it cannot show the mark move: this is proven only once real lessons exist. A watched lesson keeps its
exercises button, so a student can practice again [00:32:13]. "Practice" tells the student the
exercises were done [00:32:32].

25 lessons do not fit one window, so the list scrolls inside its own box and opens with the lesson
the student is at at the top of the box; the lessons already watched are above it [00:25:27,
00:29:39]. Opening the page scrolls the box, never the page. A keyboard user can scroll the box: the
box itself takes focus, because a later lesson has no link to tab to. On a phone the box and the
page must not fight: the box is never more than two thirds of the window tall, so part of the page
always shows beside it to scroll the page by, and once the box reaches its end, scrolling goes on
to the page.

The real page shows lessons only from real lessons, so today it shows none. The click-through shows
25 sample lessons, named "Sample lesson 1" to "Sample lesson 25", with no invented course titles,
and each one's buttons open the sample lesson or its exercises.

The heading before starting and the soon line keep their wording keys (`my_course_heading`,
`my_course_body`), so ENROLL-01 holds unchanged.

On every course page, an enrolled student who is signed in has My course in the top bar.

## The goal on the real pages, until the first lesson is real

No real page asks for the goal, stores it or shows it. The enroll page no longer asks it, the course
page shows none, and the first lesson and the finished page exist only in the click-through. Goals
written on the old enroll page stay in the database, shown nowhere, for the first lesson to use.

## A lesson

One lesson is: its number and title, one line on what to do ("Watch the video or read the lesson,
then try the exercises"), a large two-minute video, the same lesson as text under it, and its
exercises. No unit is named. With no video set, the video slot shows an empty frame of the right
shape. The video is as wide as the page's content. Its only limit is the window's height: it is
never taller than the window, so a student who scrolls to it sees the whole video at once. That
limit is set once as a named size in the stylesheet. Avigail: "the video would take up most of the
screen" [00:39:14]; David agreed the video is larger [00:38:29–00:38:42].

The videos are on YouTube. Avigail, 2026-12-29: "I guess the decision is that we're going with
YouTube. We will have to figure out the ads after." A lesson's video is a YouTube video ID, shown in
YouTube's privacy-enhanced player, in a frame that is part of the page, so it plays with no script.
YouTube forbids anything in front of its player and forbids taking the player away at the end
(`learngemara-docs/product/mvp-research/04-youtube-video-in-page.md`), so nothing of ours is ever on
the video.

One layout, combining the two shown to David on 2026-12-22. Avigail, 2026-12-24: "I think we can
combine all three. We can have video, start the exercise, read it as text, start the exercise, and
when the video ends, start the exercise and refresh." From the top:

- the video;
- the button "Start the exercises";
- the lesson as text;
- the button "Start the exercises" again, so a student who reads instead of watching reaches the
  exercises without scrolling back.

Both buttons have the same words and open the first exercise. The first is the page's main action.
On the first lesson both read "Get started" instead, since what follows are questions about the
student and not exercises.
When the video ends, a panel with "Go to the exercises" appears directly under the player, above
the first button. The player stays as YouTube leaves it, with YouTube's own replay button, so the
page has no "Rewatch" of its own (Avigail, 2026-12-29: "I think the real YouTube player gives you a
rewatch"). The panel is announced politely to a screen reader and the keyboard reaches it after the
player; the cursor is not moved. When the video plays again, the panel hides. "Go to the exercises"
was learngemara-7b's ruling on 2026-12-23, so the course uses one word, "exercises".

The page learns that the video ended from YouTube's player script, with a plain script of its own.
With no script the panel never shows, and the two "Start the exercises" buttons are there as always.
The click-through also shows the end of the video as its own state, with the panel showing from the
start, so a reviewer need not watch a video through. Recording that a lesson was watched is not
built: it needs lessons in the database. The script has one place it will be sent from.

On a laptop screen, checked at 1366 by 650 pixels (the browser area of a 1366 by 768 laptop), the
title is in view on opening, and the whole video fits in the window once scrolled to. The button
under the video may need scrolling, and so may "Go to the exercises" at the end of the video: the
student scrolls to it, and the page is not resized for it (Avigail, 2026-12-29). A large video wins over the button being in view:
Avigail called fitting the screen "less important because the movie size might change"
(2026-12-22) and dropped the point in the meeting [00:54:37] (learngemara-7b for Avigail,
2026-12-23). The text is reached by scrolling: with a whole lesson as text, scrolling has a reason
[00:48:33].

Exercises are of these kinds: multiple choice, a short answer, a longer answer in the student's own
words, and in the first lesson a choice with an "Other" box and a tick box. Multiple choice shows
Correct or Not quite as soon as an option is picked, each with its own mark.

After the last exercise, Submit leads to Review your answers. It uses fewer and smaller words than
before. When it lists answers, the heading is followed by "Review your answers and compare your
written responses with the examples." Each exercise is listed, and no mark relies on color:

| Exercise | Mark | Word | Then |
|---|---|---|---|
| Multiple choice, right | a check mark | Correct | the answer I picked |
| Multiple choice, wrong | a cross | Not quite | the answer I picked, and the right option |
| Written | none | none | my answer and an example answer |

A written answer is not graded: whether answers are checked automatically is David's open question
[00:54:44]. So it carries no mark and no word, and nothing on it reads as "Correct" (until
2026-12-29 it showed "Answered" with a mark of its own). My answer and the example answer sit side by side on a computer, one under the other
on a phone, as before. The example answer is not shown in the color of a correct answer, so it does not read
as "you were right", and the student's answer does not look like a box to type in. "Lesson
complete!" ends the review, with a check mark.

The streak shows in the course header as a number of days, such as "5-day streak". How a streak day
is counted is David's open question; these screens show only the number, and only when there is
one.

On a phone the screens leave less empty space above and between their parts; the text keeps its
size.

## The first lesson

The first lesson looks like any other lesson. Its exercises are five questions, one per screen, in
this order:

1. Stage of life, with the same examples and "Other" box as the enroll page had, and the enroll
   page's wording. Optional.
2. "How comfortable do you feel analyzing a case in Gemara?": Not yet, A little, Fairly, Very. No
   answer is right. The wording stays as it was. Avigail, 2026-12-23: "You can leave it as is. We're
   going to need to fix up this whole thing deeply in the future, so at this point just leave it as
   is."
3. Whether there is a sugya the student is particularly interested in. Optional. The box holds an
   example, "For example: Moed Katan, daf bet, amud alef", which goes away when the student types
   [00:41:43–00:45:53].
4. What the student would like to get out of the course. Optional. A note under it says it will be
   shown again at the end, so they can see their own progress [00:46:11].
5. The pledge, with the enroll page's wording, as a tick box the student must tick to finish the
   lesson. The click-through checks nothing.

The first lesson has no example answers, so its review shows only "Lesson complete!".

## The finished page

After the capstone: "You've completed the course!", a short line on what the student worked
through, without claiming they have mastered it, the goal they wrote in the first lesson, if they
wrote one, and the question whether they feel closer to it. Then the tool, under "Put what you've
learned into practice": a video slot for the two-minute tool video and a link that opens the tool.
It is reached only signed in, so it never offers Sign in.

## Ready for Hebrew later

The course will be shown in Hebrew later, as one page with an English and a Hebrew wording file and
the language in the address (`learngemara-docs/product/HEBREW-ENGLISH.md`). Nothing Hebrew is built
now, but the new screens are built so it needs no rework: every word comes from the wording file,
spacing and position are written as start and end, links come from route names, and every arrow is
the one shared arrow.

## Retired scenarios

These IDs are retired and are not reused:

- MYCOURSE-02 showed the goal on the course page. The goal moves to the first lesson and the finished
  page (Avigail, 2026-12-22); MYCOURSE-05 says the course page shows none.
- LESSON-09 described layout one and LESSON-10 layout two, for David to choose between. Avigail
  combined them into one layout on 2026-12-24; LESSON-12 and LESSON-13 describe it.

---

## Scenarios

```gherkin
Feature: Course screens

  Scenario: SCREENS-01 - The click-through lists every course screen          (specified)
    Given the screens setting is on
    And I am not signed in
    When I open "/screens" on the course address
    Then I see a link to each course screen and each of its states
    And among them the course page before the first lesson, in progress, and with the current lesson watched and its exercises not done
    And one lesson, and the same lesson at the end of the video
    And the first lesson's five questions and the end of the first lesson
    And a multiple-choice exercise with the correct answer picked and with a wrong one picked
    And the finished page with a goal and without one
    And each link opens its screen without asking me to sign in
    And every click-through screen shows a visible "sample" mark
    And every click-through page tells search engines not to index it

  Scenario: SCREENS-02 - The click-through is off unless turned on            (specified)
    Given the screens setting is not set
    When I open "/screens" or any screen under it on the course address
    Then I am told the page is not found

  Scenario: SCREENS-03 - The click-through stores nothing                     (specified)
    Given the screens setting is on
    When I go through every screen and submit every form in the click-through
    Then the click-through stores nothing of its own: it runs no database query

  Scenario: SCREENS-04 - The click-through and the real page share a template (specified)
    Given I am enrolled and have not started
    When I open my course page
    And I open the course page before the first lesson in the click-through
    Then both are drawn by the same template

  Scenario: SCREENS-08 - The click-through shows the signed-in top bar, real pages do not (specified)
    Given the screens setting is on
    And I am not signed in
    When I open any click-through screen other than the list
    Then the top bar shows a sample name with the sample mark, My course and Sign out
    And My course opens the click-through's course page in progress, not the real course page
    And it does not offer Sign in
    And Sign out sends nothing: pressing it does nothing
    And on a phone-width screen My course is next to the logo and Sign out is in the menu (COURSE-15)
    When I open a real course page without signing in
    Then the top bar offers Sign in and shows no name

  # US-C1
  Scenario: MYCOURSE-01 - The course page says where I stand and offers one action (specified)
    Given I am enrolled and have not started
    When I open my course page
    Then the heading welcomes me as enrolled
    And I am told how the course runs: a two-minute video a day, then practice
    And the line on how the course runs states no number of lessons
    And when the first lesson exists, there is one primary action, "Start", which opens the first lesson
    And until it exists, I am told it will open here soon
    Given I have started
    Then the heading is "My course"
    And the one primary action is "Continue learning", which opens the lesson I am at
    Given the lesson I am at was watched and its exercises are not done
    Then "Continue learning" opens that lesson's exercises

  # US-C6
  Scenario: MYCOURSE-03 - The course page lists every lesson in order       (specified)
    Given the screens setting is on
    When I open the course page in the click-through
    Then I see the 25 sample lessons in order, and no unit is named
    And the lesson I am at is labeled "You are here" and has Open
    And before I start, "You are here" is on the first lesson
    And a watched lesson shows its title only, with Review and an exercises button, and no "Done" label
    And a later lesson shows its paragraph and cannot be opened
    And "You are here" and a watched lesson differ by more than color
    And above the list one line says how many lessons are completed out of all of them, "7 of 25 completed" in progress
    And a lesson counts as completed once it is watched
    And the real course page, while it has no lessons, shows no such line

  Scenario: MYCOURSE-04 - The real course page shows no invented lesson        (specified)
    Given there are no real lessons yet
    And I am enrolled
    When I open my course page
    Then no lesson and no lesson paragraph is shown
    And no sample wording appears anywhere on the page

  Scenario: MYCOURSE-05 - The course page shows no goal                       (specified)
    Given I am enrolled, with a goal stored from before
    When I open my course page
    Then my goal is not shown
    And no course page in the click-through shows a goal

  Scenario: MYCOURSE-06 - The lesson list is compact                         (specified)
    Given the screens setting is on
    When I open the course page in the click-through on a computer
    Then each lesson box has at most 16 pixels of space above and below its text
    And the space between two lesson boxes is at most 8 pixels
    And a watched lesson's box is shorter than the box of a later lesson
    And no button in a lesson box sits on a row of its own
    And the lesson text keeps its size

  Scenario: MYCOURSE-07 - My course is in the top bar for an enrolled student  (specified)
    Given I am enrolled and signed in
    When I open any course page
    Then the top bar has a link to My course
    Given I am not signed in
    Then the top bar has no link to My course

  Scenario: MYCOURSE-08 - The lesson list scrolls and opens where I am         (specified)
    Given the screens setting is on
    When I open the course page in progress in the click-through
    Then the list scrolls inside its own box
    And the lesson I am at is at the top of the box, with the watched lessons above it
    And the page itself has not scrolled
    And I can move into the box with the keyboard and scroll it
    Given a phone-width screen
    Then the box is at most two thirds of the window tall
    And when the box reaches its end, scrolling goes on to the page

  Scenario: MYCOURSE-09 - A lesson watched with its exercises not done       (specified)
    Given the screens setting is on
    When I open the course page with the current lesson watched and its exercises not done
    Then that lesson keeps "You are here", with Review and "Do the exercises"
    And the next lesson has Open
    And no other later lesson can be opened

  Scenario: MYCOURSE-10 - The exercises button says whether I did them       (specified)
    Given the screens setting is on
    When I open the course page in progress in the click-through
    Then a watched lesson whose exercises I did has "Practice"
    And a watched lesson whose exercises I did not do has "Do the exercises"

  # US-C3
  Scenario: LESSON-01 - A lesson shows its number, title, what to do, video and text (specified)
    When I open a lesson
    Then I see its lesson number and its title, and no unit
    And one line telling me to watch the video or read the lesson, then try the exercises
    And a large video slot, or an empty frame of the same shape when no video is set
    And a set video is a YouTube video in YouTube's privacy-enhanced player, with nothing of the page in front of it
    And with no script the video is still there to play
    And the lesson as text under the video, on a computer as on a phone

  # US-C4
  Scenario: LESSON-02 - Exercises come one at a time                          (specified)
    When I start a lesson's exercises
    Then I see one exercise and where it stands, such as "Question 1 of 3"
    And I can go to the next exercise and back to the one before

  # US-C4
  Scenario: LESSON-03 - Multiple choice checks at once                        (specified)
    When I pick an option in a multiple-choice exercise
    Then I see at once whether it is correct
    And a correct answer shows a check mark and "Correct", a wrong one a cross and "Not quite"
    And correct and not correct differ by more than color

  # US-C4
  Scenario: LESSON-04 - Written answers have a field to fit                   (specified)
    When I reach a short-answer exercise
    Then it has a one-line field
    When I reach an in-your-own-words exercise
    Then it has a larger field
    And either field takes Hebrew or English, each in its own direction

  # US-C4
  Scenario: LESSON-05 - Reviewing my answers at a glance                      (specified)
    When I submit the last exercise
    Then I see "Review your answers"
    And under the heading is "Review your answers and compare your written responses with the examples."
    And each exercise is listed
    And a right multiple-choice answer shows a check mark, "Correct" and the answer I picked
    And a wrong one shows a cross, "Not quite", the answer I picked and the right option
    And a written answer shows no mark and no word such as "Answered", only my answer and an example answer
    And my answer and the example answer sit side by side, one under the other on a phone
    And "Correct" and "Not quite" can be told apart without color
    And the example answer is not in the color of a correct answer
    And my answer does not look like a box I can type in
    And the review's text is smaller than a lesson's text
    And I am told the lesson is complete, with a check mark

  Scenario: LESSON-06 - The first lesson asks about me                        (specified)
    When I go through the first lesson's exercises
    Then there are five, one per screen, in this order
    And above the first I read "Before we dive into the method, let's take a moment to think about where you're starting and what you'd like to achieve."
    And the first asks my stage of life, with its examples and an "Other" box, which I may leave empty
    And the second asks how comfortable I feel analyzing a case in Gemara, and no answer is marked right or wrong
    And the third asks whether there is a sugya I am particularly interested in, which I may leave empty
    And the fourth asks what I would like to get out of the course, which I may leave empty, with a note that it will be shown to me again at the end
    And the fifth is the pledge, as a tick box
    And at its end I am told the lesson is complete

  # US-C5
  Scenario: LESSON-07 - My streak shows in the course header                  (specified)
    Given I have a streak
    When I open my course page or a lesson
    Then the header shows my streak as a number of days, such as "5-day streak"
    Given I have no streak
    Then the header shows no streak

  Scenario: LESSON-08 - A lesson's video is large and fits the window        (specified)
    Given a laptop-sized window, 1366 by 650 pixels
    When I open a lesson
    Then its title is in view without scrolling
    And the video is as wide as the page's content, or as tall as the window allows
    And once I scroll to the video, the whole of it is in the window
    When I open a lesson at the end of the video and scroll to the video
    Then the whole of it is in the window, and "Go to the exercises" is directly under it

  Scenario: LESSON-11 - The sugya question shows an example in its box        (specified)
    When I reach the first lesson's sugya question
    Then the empty box shows "For example: Moed Katan, daf bet, amud alef"
    And the example goes away when I type
    And it is not sent as my answer

  Scenario: LESSON-12 - A lesson offers the exercises under the video and under the text (specified)
    Given the screens setting is on
    When I open a lesson
    Then I see, from the top, the video, the button "Start the exercises", the lesson text, and the button "Start the exercises" again
    And there is no button on the video
    And on the first lesson both buttons read "Get started" instead
    And both buttons open the first exercise
    And only the first is the page's main action

  Scenario: LESSON-13 - At the end of the video, Go to the exercises under it  (specified)
    Given the screens setting is on
    When I open a lesson
    Then nothing shows between the video and the first "Start the exercises" button
    When the video ends
    Then "Go to the exercises" shows directly under the video, above that button
    And nothing is on the video, and the page has no "Rewatch": the player has its own
    And the keyboard reaches "Go to the exercises" after the player, and the cursor has not moved
    And it is announced politely
    And "Go to the exercises" opens the first exercise
    When the video plays again
    Then "Go to the exercises" hides
    When I open the click-through's lesson at the end of the video
    Then "Go to the exercises" is showing under the video from the start
    And the two "Start the exercises" buttons are still under the video and under the text
    Given my browser runs no script
    Then "Go to the exercises" never shows, and the two "Start the exercises" buttons are there

  # US-C9
  Scenario: FINISHED-01 - The finished page shows my goal and hands me the tool (specified)
    When I open the finished page
    Then I am told I have completed the course
    And I see a short line on what I worked through, with no claim that I have mastered it
    And when I wrote a goal in the first lesson, I see it, and I am asked whether I feel closer to it
    And when I wrote none, no goal is shown
    And it does not mention a program head
    And it does not offer Sign in
    And under "Put what you've learned into practice" there is a slot for the tool video and a link that opens the tool on the tool's address

  Scenario: PLAIN-01 - The plain pages take the course look                   (specified)
    When I open the privacy, contact or accessibility page
    Then its headings use the course heading part and its width is the plain-page column
    And its wording is unchanged

  Scenario: SCREENS-05 - Every course screen fits a phone                     (specified)
    Given a phone-width screen
    When I open any course screen
    Then the page does not scroll sideways
    And its main action can be reached

  Scenario: SCREENS-06 - New course screens are ready for Hebrew              (specified)
    When I read the templates of the course screens
    Then no words are typed into them: all wording comes from the wording file
    And no spacing, border, alignment or position is written as left or right
    And no address is typed into them: links come from route names
    And every arrow is the shared arrow part

  Scenario: SCREENS-07 - The click-through screens meet the accessibility checks (specified)
    Given the screens setting is on
    When I open any click-through screen
    Then there is one main heading and the headings are in order
    And links, buttons, questions and form boxes can be reached with the keyboard
    And the main text, button colors and text on every colored box and panel meet the contrast the statement claims
```
