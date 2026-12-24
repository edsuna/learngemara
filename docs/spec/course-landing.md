# Course landing page

The course has its own address, `course.howtolearngemara.org`, separate from the tool at
`app.howtolearngemara.org`. Its home is the page a program head forwards to a prospective student,
so it must say what the course does for that person, show them a real analyzed case without asking
for an account, and offer one clear way to enroll.

The page does not pass through the tool's home page, and the tool's home page does not change:
`HOME-01` to `HOME-06` still hold on every other address. The same application serves both, and only
requests for the course address reach these routes.

The wording lives in `lang/en/course.php`, so it can be edited without touching the template. The
scenarios deliberately do not quote it. The page is English only for now; Hebrew is one more file,
`lang/he/course.php`, when it is wanted.

Enrolling is specified in `enrollment.md`, and the privacy, contact and accessibility pages in
`site-pages.md`.

## Wording

The course is called "How to Learn Gemara". Avigail, 2026-12-24: "Let's call it How to Learn
Gemara." It replaces "The Analytic Skillset Course". The name is the landing page's title: its
browser tab, the title a shared link shows, and the title of its video frame. The browser tab, as on
every page of the site, ends with a dash and the site's name setting, so it reads "How to Learn
Gemara - " and that name; the shared-link title and the frame's title are the name alone. The
tool keeps its own name, "Analytic Skillset Tool", which is David's.

The course pages say "Sign in". The tool's top bar keeps "Log in" (`HOME-03`).

## Going to the tool

Links to the tool always leave the course address, using the `course.tool_url` setting. Until the
first rollout the course runs on its own copy of the database, so a case created on the course
address would never reach the real tool.

The tool link sits in the menu of every course page. It is not a button on the landing page: the
page has one primary action, Enroll.

## The look

The page follows Atara's design, chosen on 2026-12-01. Every color, font and corner shape is a named
value in the `@theme` block of `resources/css/app.css`. Templates use the names and never a raw
value, so one edit there reaches all six course pages.

Colors are named by what they are for, not by how they look:

| Name | Used for |
|---|---|
| `paper` | The page background |
| `ink` | Text, buttons, the dark panels |
| `act` | The first numbered box, the mark on the headline |
| `conditions` | The second numbered box |
| `ruling` | The third numbered box, the mark and the button on the closing panel |
| `wash` | The questions and answers panel, notices |
| `card` | White surfaces inside a picture or a form |
| `line` | Thin grey lines inside pictures |

There are three fonts: one for headings, one for text, and one for Hebrew. They are served from the
site's own address. The privacy policy says third parties do not collect activity here, so nothing
is loaded from a font service.

A highlight mark is a band of color behind a few words. Only the headline and the closing line carry
one. The About the method text has none, and the pictures in the numbered boxes use one accent each,
because highlighting is not part of what the course teaches.

The logo is the existing file, `images/course-logo.png`.

## The slideshow slot

The dark panel under the hero holds the slideshow, or a video. The page decides only the shape of the
panel: wide (16 to 9) on a computer and tall (4 to 5) on a phone. Whatever is configured fills it.
With nothing configured the panel is not shown at all.

## Menu and footer

The menu holds About the method and Use the tool, and the student's name once signed in. Sign in, or
Sign out, stays outside the menu so it is always one tap away. Contact, Privacy and Accessibility
live in a footer at the bottom of every course page.

## Questions and answers

The questions and their answers are a list in `lang/en/course.php`. The page shows however many the
list holds. They open and close without any script, so they work with a mouse, a finger or a
keyboard.

---

## Scenarios

```gherkin
Feature: Course landing page

  # US-W1
  Scenario: COURSE-01 - The course address serves the landing page            (specified)
    When I open "/" on the course address
    Then I see the course landing page
    When I open "/" on any other address
    Then I see the tool's home page

  # US-W1
  Scenario: COURSE-02 - The page says what the course does for me             (specified)
    When I open the course landing page
    Then the logo is shown
    And the main heading states the promise of the course
    And some of its words carry a highlight mark, and the heading still reads as one sentence
    And a supporting line follows it
    And a round badge beside them sums up the course in a few words, and it does not move

  # US-W1
  Scenario: COURSE-03 - Enroll is the one primary action                      (specified)
    When I open the course landing page
    Then there is an Enroll link near the top of the page
    And it leads to "/enroll" on the course address
    And for someone not signed in, with a script, it opens the Enroll pop-up instead (ENROLL-40)

  # US-W1
  Scenario: COURSE-04 - There is a door to the tool                           (specified)
    When I open any course page
    Then the menu has a link to the tool
    And it leads to the tool's address, not the course address
    And the landing page has no tool button beside Enroll

  # US-W1
  Scenario: COURSE-05 - An analyzed case can be seen without an account       (specified)
    Given I am not signed in
    And an example case is configured and it is public
    When I open the course landing page
    Then there is a link to that case on the tool's address
    When the example case is not configured, or is not public
    Then that link leads to the list of public cases instead

  # US-W1
  Scenario: COURSE-06 - The page explains how the course works                (specified)
    When I open the course landing page
    Then I see three numbered boxes, one for each point of the course experience
    And each box has its number, a picture and its point
    And the boxes sit side by side on a computer and one under another on a phone

  # US-W1
  Scenario: COURSE-07 - The method is explained on the page                   (specified)
    When I open the course landing page
    Then there is an About the method section on the page

  # US-W1
  Scenario: COURSE-08 - The navigation offers About the method                (specified)
    When I open the course landing page
    Then the navigation links to the About the method section

  # US-W5
  Scenario: COURSE-09 - The top of the page reflects whether I am signed in   (specified)
    Given I am not signed in
    When I open the course landing page
    Then I am offered "Sign in"
    Given I am signed in
    When I open the course landing page
    Then I see my name
    And I am offered a way to sign out

  # US-W1
  Scenario: COURSE-10 - The page fits a phone                                 (specified)
    Given a phone-width screen
    When I open the course landing page
    Then the page does not scroll sideways
    And every link in the menu can be reached, with the menu open
    And the Enroll link is visible without scrolling

  # US-W1
  Scenario: COURSE-11 - The slideshow slot appears only when there is something to show (specified)
    Given a landing video address is configured
    When I open the course landing page
    Then a dark panel under the hero shows it
    And the panel is 16 to 9 on a computer-width screen
    And the panel is 4 to 5 on a phone-width screen
    When no landing video address is configured
    Then no panel is shown
    And the rest of the page is unchanged

  # US-W5
  Scenario: COURSE-12 - Signing in from the course returns to the course      (specified)
    Given I am not signed in
    And I am on the course landing page
    When I choose "Sign in"
    And I sign in
    Then I am back on the course landing page

  # US-W8
  Scenario: COURSE-13 - An enrolled student is not asked to enroll again      (specified)
    Given I am enrolled
    When I open the course landing page
    Then every Enroll link is replaced by a link to my course page

  Scenario: COURSE-14 - The site's colors, fonts and logo are used            (specified)
    When I open the course landing page
    Then the background is the paper color and the text is the ink color
    And the Enroll button near the top is the ink color with light text
    And the three numbered boxes are the act, conditions and ruling colors
    And headings use the heading font and other text uses the text font
    And the course logo is shown

  # US-W1
  Scenario: COURSE-15 - On a phone the top bar collapses into a menu          (specified)
    Given a phone-width screen
    When I open any course page
    Then next to the logo I see only "Sign in", or "Sign out" if I am signed in, and a menu icon
    When I open the menu, by tapping or with the keyboard
    Then I see About the method and Use the tool
    And my name, if I am signed in
    When I choose a link, tap outside the menu, or press Escape
    Then the menu closes
    Given a computer-width screen
    Then there is no menu icon and all the links show in the top bar

  Scenario: COURSE-16 - Every course page ends with a footer                  (specified)
    When I open any course page
    Then at the bottom there is a footer with the site's name
    And it links to Contact, Privacy and Accessibility
    And those three links are not in the top bar or the menu

  # US-W1
  Scenario: COURSE-17 - Questions and answers open and close                  (specified)
    When I open the course landing page
    Then I see every question from the wording file
    And the first answer is showing and the others are hidden
    When I click a hidden question
    Then its answer shows
    When I click it again
    Then its answer hides
    When I move to a question with the keyboard and press Enter or Space
    Then its answer shows or hides the same way

  Scenario: COURSE-18 - One palette serves every course page                  (specified)
    When a named color is changed in one place
    Then the landing, enroll, my course, privacy, contact and accessibility pages all show the new color

  Scenario: COURSE-19 - Fonts come from the site's own address                (specified)
    When I open the course landing page
    Then the heading and text fonts load
    And every font file comes from the site's own address
    And nothing is requested from a font service

  # US-W1
  Scenario: COURSE-20 - The closing line repeats the invitation               (specified)
    When I open the course landing page
    Then a dark panel near the bottom holds the closing line and an Enroll link
    And some words of the closing line carry a highlight mark
    And the About the method text carries no highlight mark

  Scenario: COURSE-21 - Buttons have one shape on every course page           (specified)
    When I open the landing page or the intake form
    Then every button has the same fully rounded ends
    And so does Sign in, or Sign out, in the top bar

  Scenario: COURSE-22 - The course is called How to Learn Gemara            (specified)
    When I open the landing page
    Then the browser tab reads "How to Learn Gemara", a dash, and the site's name setting
    And the title a shared link shows is "How to Learn Gemara"
    And the video frame, when there is one, is titled "How to Learn Gemara"
    And "The Analytic Skillset Course" is nowhere on the page
```
