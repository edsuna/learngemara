# Course screens

The screens a student sees inside the course, after enrolling: the course page, a lesson with its
exercises and the review of the answers, and the finished page. The plain pages (privacy, contact,
accessibility) take the same look.

Atara designed the landing page. She has not yet designed these screens, so they are built from the
landing page's own named colors, fonts, corner shapes and shared parts (see `course-landing.md`,
The look). She reviews them once they can be seen. The structure comes from the wireframes made for
her on 2026-08-23, as changed by the meetings since:

- Nothing is locked. Later units are shown and can be opened (2026-08-25, confirmed by Avigail
  2026-12-21).
- Exercises come one at a time, "Question 1 of 3", with back and next. The review of the answers
  is its own screen after submit (2026-08-25).
- The finished page does not mention a program head (2026-08-25).
- The first lesson is an introduction. Its exercises are a self-check of how comfortable the
  student feels analyzing a case, which sugya they want to work on (2026-12-15), and the goal
  question (Avigail, 2026-12-22).
- The goal. Avigail, 2026-12-22: "In the first class fills in the goal, and the last class echoes
  it back to you." The goal is asked in the first lesson, not on the enroll page or the course page,
  and the finished page shows it back. This replaces the 2026-08-25 decision that the finished page
  does not quote the goal back.
- Time. Avigail, 2026-12-22: "The movie is supposed to be 2 minutes a day, and then you practice."
  The course page says the same as the landing page, and states no number of lessons, which David
  has not set.
- The wireframes' Home screen is not built (Avigail, 2026-12-21).

The words follow one vocabulary, from a first-time reader's review that Avigail accepted on
2026-12-22: "Question 1 of 3", "Correct", "Review your answers", "Example answer", "Lesson
complete!", "Done" for a finished unit, "You are here" for the current one, and no label for a unit
not yet started. The wording is in `lang/en/course.php`, and David may still edit it.

Units, unit descriptions, lessons, exercises, example answers and videos are David's content and do
not exist yet. Until they do, the click-through is filled from sample data, marked as sample. Real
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

The states include a multiple-choice exercise with the correct answer picked and with a wrong one
picked, and the finished page with a goal and without one.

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
lesson 1, or Continue learning once started. Until the first lesson exists, the real page shows
instead the line that the first lesson will open there soon; the click-through shows the button.
The course page shows no goal.

Beside it, or below it on a phone, is the course path: each unit with a short paragraph, readable
without clicking (2026-08-25). A finished unit is labeled Done and the current one You are here,
each in its own color; a unit not yet started has no label. No unit is shown locked. The boxes are
compact: little padding inside and little space between them, with the text at its size (Avigail,
2026-12-22). The real page shows the path only from real units, so today it shows none. The
click-through shows a sample path, and each sample unit opens the sample lesson.

The heading before starting and the soon line keep their wording keys (`my_course_heading`,
`my_course_body`), so ENROLL-03 holds unchanged.

On every course page, an enrolled student who is signed in has My course in the top bar.

## The goal on the real pages, until the first lesson is real

No real page asks for the goal, stores it or shows it. The enroll page no longer asks it, the course
page shows none, and the first lesson and the finished page exist only in the click-through. Goals
written on the old enroll page stay in the database, shown nowhere, for the first lesson to use.

## A lesson

One lesson is: its place in the course, its title, one line on what to do ("Watch the video or read
the lesson, then try the exercises"), a two-minute video, the same lesson as text, and its
exercises. With no video set, the video slot shows an empty frame of the right shape. The text sits
beside the video on a computer and under it on a phone. On a laptop screen the lesson fits without
scrolling (Avigail, 2026-12-22, marked less important, since the video size may change): checked at
1366 by 650 pixels, the browser area of a 1366 by 768 laptop, with a lesson text of sample length.
A longer text may need scrolling.

Exercises are of three kinds: multiple choice, a short answer, and a longer answer in the student's
own words. Multiple choice shows Correct or Not quite as soon as an option is picked. After the last
exercise, Submit leads to Review your answers: each written exercise with the student's answer and
an example answer side by side, then Lesson complete!. The example answer is not shown in the
color of a correct answer, so it does not read as "you were right", and the student's answer does
not look like a box to type in.

The streak shows in the course header as a number of days, such as "5-day streak". How a streak day
is counted is David's open question; these screens show only the number, and only when there is
one.

On a phone the screens leave less empty space above and between their parts; the text keeps its
size.

## The finished page

After the capstone: "You've completed the course!", a short line on what the student worked
through, without claiming they have mastered it, the goal they wrote in the first lesson, if they
wrote one, and the question whether they feel closer to it. Then the tool, under "Put what you've
learned into practice": a video slot for the two-minute tool video and a link that opens the tool.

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

---

## Scenarios

```gherkin
Feature: Course screens

  Scenario: SCREENS-01 - The click-through lists every course screen          (specified)
    Given the screens setting is on
    And I am not signed in
    When I open "/screens" on the course address
    Then I see a link to each course screen and each of its states
    And among them a multiple-choice exercise with the correct answer picked and with a wrong one picked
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
    And I open the not-started course page in the click-through
    Then both are drawn by the same template

  # US-C1
  Scenario: MYCOURSE-01 - The course page says where I stand and offers one action (specified)
    Given I am enrolled and have not started
    When I open my course page
    Then the heading welcomes me as enrolled
    And I am told how the course runs: a two-minute video a day, then practice
    And I am not told a number of lessons
    And when the first lesson exists, there is one primary action, Start lesson 1
    And until it exists, I am told it will open here soon
    Given I have started
    Then the heading is "My course"
    And the one primary action is Continue learning

  # US-C6
  Scenario: MYCOURSE-03 - The course path shows every unit, none locked       (specified)
    Given the screens setting is on
    When I open the course page in the click-through
    Then I see every sample unit in order, each with a short paragraph I can read without clicking
    And a finished unit is labeled Done, and the current one You are here, each in its own color
    And a unit not yet started has no label
    And none of them is shown locked: each one opens the sample lesson

  Scenario: MYCOURSE-04 - The real course page shows no invented unit          (specified)
    Given there are no real units yet
    And I am enrolled
    When I open my course page
    Then no unit and no unit paragraph is shown
    And no sample wording appears anywhere on the page

  Scenario: MYCOURSE-05 - The course page shows no goal                       (specified)
    Given I am enrolled, with a goal stored from before
    When I open my course page
    Then my goal is not shown
    And no course page in the click-through shows a goal

  Scenario: MYCOURSE-06 - The course path is compact                         (specified)
    Given the screens setting is on
    When I open the course page in the click-through on a computer
    Then each unit box has at most 16 pixels of space above and below its text
    And the space between two unit boxes is at most 8 pixels
    And the unit text keeps its size

  Scenario: MYCOURSE-07 - My course is in the top bar for an enrolled student  (specified)
    Given I am enrolled and signed in
    When I open any course page
    Then the top bar has a link to My course
    Given I am signed in and not enrolled, or not signed in
    Then the top bar has no link to My course

  # US-C3
  Scenario: LESSON-01 - A lesson shows its place, title, what to do, video and text (specified)
    When I open a lesson
    Then I see its unit and lesson number and its title
    And one line telling me to watch the video or read the lesson, then try the exercises
    And a video slot, or an empty frame of the same shape when no video is set
    And the lesson as text, beside the video on a computer and under it on a phone

  # US-C4
  Scenario: LESSON-02 - Exercises come one at a time                          (specified)
    When I start a lesson's exercises
    Then I see one exercise and where it stands, such as "Question 1 of 3"
    And I can go to the next exercise and back to the one before

  # US-C4
  Scenario: LESSON-03 - Multiple choice checks at once                        (specified)
    When I pick an option in a multiple-choice exercise
    Then I see at once whether it is correct
    And correct and not correct differ by more than color

  # US-C4
  Scenario: LESSON-04 - Written answers have a field to fit                   (specified)
    When I reach a short-answer exercise
    Then it has a one-line field
    When I reach an in-your-own-words exercise
    Then it has a larger field
    And either field takes Hebrew or English, each in its own direction

  # US-C4
  Scenario: LESSON-05 - Reviewing my answers beside example answers           (specified)
    When I submit the last exercise
    Then I see "Review your answers"
    And for each written exercise my answer and an example answer side by side, one under the other on a phone
    And the example answer is not in the color of a correct answer
    And my answer does not look like a box I can type in
    And I am told the lesson is complete

  Scenario: LESSON-06 - The first lesson is an introduction                   (specified)
    When I open the first lesson
    Then its exercises ask how comfortable I feel analyzing a case
    And which sugya I want to work on
    And what I would like to get out of the course, which I may leave empty

  # US-C5
  Scenario: LESSON-07 - My streak shows in the course header                  (specified)
    Given I have a streak
    When I open my course page or a lesson
    Then the header shows my streak as a number of days, such as "5-day streak"
    Given I have no streak
    Then the header shows no streak

  Scenario: LESSON-08 - A lesson fits a laptop screen                         (specified)
    Given a laptop-sized window, 1366 by 650 pixels
    When I open a lesson with a text of sample length
    Then I see its title, the video, the text and the button to start the exercises without scrolling

  # US-C9
  Scenario: FINISHED-01 - The finished page shows my goal and hands me the tool (specified)
    When I open the finished page
    Then I am told I have completed the course
    And I see a short line on what I worked through, with no claim that I have mastered it
    And when I wrote a goal in the first lesson, I see it, and I am asked whether I feel closer to it
    And when I wrote none, no goal is shown
    And it does not mention a program head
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
