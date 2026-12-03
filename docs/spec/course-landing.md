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

The course pages say "Sign in". The tool's top bar keeps "Log in" (`HOME-03`).

## Going to the tool

Links to the tool always leave the course address, using the `course.tool_url` setting. Until the
first rollout the course runs on its own copy of the database, so a case created on the course
address would never reach the real tool.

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
    And a supporting line follows it

  # US-W1
  Scenario: COURSE-03 - Enroll is the one primary action                      (specified)
    When I open the course landing page
    Then there is an Enroll link near the top of the page
    And it leads to "/enroll" on the course address

  # US-W1
  Scenario: COURSE-04 - There is a door to the tool                           (specified)
    When I open the course landing page
    Then there is a link to the tool
    And it leads to the tool's address, not the course address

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
    Then I see the three points describing the course experience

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
    And every link in the top bar can be reached, with the menu open
    And the Enroll link is visible without scrolling

  # US-W1
  Scenario: COURSE-11 - The video appears only when there is one              (specified)
    Given a landing video address is configured
    When I open the course landing page
    Then the video is shown
    When no landing video address is configured
    Then no video block is shown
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

  Scenario: COURSE-14 - The site's colors and logo are used                   (specified)
    When I open the course landing page
    Then the page uses the site's color scheme and the course logo

  # US-W1
  Scenario: COURSE-15 - On a phone the top bar collapses into a menu          (specified)
    Given a phone-width screen
    When I open any course page
    Then next to the logo I see only "Sign in", or "Sign out" if I am signed in, and a menu icon
    When I open the menu, by tapping or with the keyboard
    Then I see About the method, Contact, Privacy and Accessibility
    And my name, if I am signed in
    When I choose a link, tap outside the menu, or press Escape
    Then the menu closes
    Given a computer-width screen
    Then there is no menu icon and all the links show in the top bar
```
