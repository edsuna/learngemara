# Enrolling in the course

Enrolling is how a person joins the course. It is separate from having an account: anyone with an
account can use the tool without ever enrolling. Enrolling absorbs signing up, so a stranger creates
an account and enrolls on one page, in one step, and someone who already uses the tool enrolls
without being asked to sign in again.

A person enrolls once. That one enrollment covers every course, and the database enforces it with a
unique index on the user.

## The enroll page

`/enroll` on the course address is one page that works for a person signed in or not:

| Who | Sees |
|---|---|
| Not signed in | The enroll page with a Google button, the account boxes and the enrollment questions |
| Signed in, not enrolled | The enroll page with the enrollment questions only |
| Enrolled | Nothing: they are sent to their course page at `/my-course` |

The page is titled "Enroll", with a welcome line under it, and looks like the other course pages: the
course layout, its colors and fonts, and the shared course parts.

A person not signed in fills in their name, email and a password, answers the enrollment questions
and accepts the pledge, and one submit creates the account, signs them in and enrolls them. If
anything is wrong, nothing is created, and what they typed is still there apart from the passwords.

Instead of the account boxes, they can continue with Google. Google brings them back to the enroll
page, signed in, where only the enrollment questions remain. Someone who already has an account
follows the sign-in link on the page and comes back to it signed in.

The enroll page is apart from the tool's register and sign-in pages, which this does not change.
The tool's register page stays as it is, for tool users.

Because the form is open to people who are not signed in, it accepts at most 10 submissions a
minute from one person, against bots.

## The questions

The page asks for the student's goal in their own words, their stage of life, and their acceptance
of the kavod pledge. Only the pledge is required. The goal and stage of life are optional, because
the only purpose of asking is to understand who the course serves, and a question should not stop
anyone from enrolling.

The page does not ask a person's age (David, meeting 2026-12-15). The self-evaluation questions
belong to the first lesson, not to this page (meeting 2026-12-15).

The answers are stored and are not shown back to the student at the end of the course. All wording
lives in `lang/en/course.php`.

## Ready for Hebrew later

The enroll page follows the rules that let a Hebrew version come later without a second page:
every word a person reads comes from `lang/en/course.php`, spacing and alignment use start and end
classes rather than left and right ones, links are built from route names, free-text boxes take
`dir="auto"`, and email and password boxes stay left-to-right. Nothing Hebrew is built now.

## My course

`/my-course` is the student's course page. For now it holds only the not-started state. The real
states and the first lesson come with their own specification, and these scenario IDs stay valid when
they do.

## Retired scenarios

These IDs are retired and are not reused:

- ENROLL-08, ENROLL-09, ENROLL-10 and ENROLL-11 described the age question and the refusal for ages
  under 13. The age question was removed (meeting 2026-12-15).
- ENROLL-13 said the intake form needs an account. The enroll page is now open to people who are not
  signed in.

---

## Scenarios

```gherkin
Feature: Enrolling

  # US-W3
  Scenario: ENROLL-01 - Enrolling as a guest creates the account and the enrollment on one page (specified)
    Given I am not signed in
    When I choose Enroll on the course landing page
    Then I am on the enroll page
    And I see boxes for my name, email and password, and the enrollment questions
    When I fill them in, accept the pledge and submit
    Then I have an account
    And I am signed in
    And I am enrolled
    And I am on my course page

  # US-W4
  Scenario: ENROLL-02 - Enrolling while signed in asks only the enrollment questions (specified)
    Given I am signed in
    And I am not enrolled
    When I choose Enroll on the course landing page
    Then I am on the enroll page
    And I am not asked to sign in or register
    And I see no boxes for name, email or password

  # US-W3, US-W4
  Scenario: ENROLL-03 - Completing the enroll page enrolls me                 (specified)
    Given I am signed in and on the enroll page
    When I write my goal, accept the pledge and submit
    Then I am enrolled
    And the time I accepted the pledge is recorded
    And I am on my course page in the not-started state

  # US-W3, US-W4
  Scenario: ENROLL-04 - The goal is optional                                  (specified)
    Given I am on the enroll page
    When I accept the pledge and submit without a goal
    Then I am enrolled
    And I am on my course page

  # US-W3, US-W4
  Scenario: ENROLL-05 - The goal has a length limit                           (specified)
    Given I am on the enroll page
    When I submit a goal longer than 1000 characters
    Then I am told it is too long
    And I am not enrolled

  # US-W3, US-W4
  Scenario: ENROLL-06 - The pledge must be accepted                           (specified)
    Given I am on the enroll page
    When I write my goal and submit without accepting the pledge
    Then I am told the pledge is needed
    And I am not enrolled
    And what I already entered is still there

  # US-W3, US-W4
  Scenario: ENROLL-07 - Stage of life is optional                             (specified)
    Given I am on the enroll page
    When I accept the pledge, leaving stage of life empty
    Then I am enrolled
    When another student also gives a stage of life
    Then that answer is stored with their enrollment

  # US-W3, US-W4
  Scenario: ENROLL-12 - Enrolling twice does not enroll me twice              (specified)
    Given I am enrolled
    When I choose Enroll, or open the enroll page
    Then I am on my course page
    When the enroll form is submitted again
    Then I still have one enrollment
    And my first answers are unchanged

  # US-W8
  Scenario: ENROLL-14 - My course page needs an account, and returns after sign-in (specified)
    Given I am enrolled
    And I am not signed in
    When I open my course page directly
    Then I am asked to sign in
    When I sign in
    Then I am on my course page

  Scenario: ENROLL-15 - My course page sends me to enroll if I have not       (specified)
    Given I am signed in
    And I am not enrolled
    When I open my course page
    Then I am on the enroll page

  # US-W3
  Scenario: ENROLL-16 - The enroll page offers Google to a guest              (specified)
    Given I am not signed in
    When I open the enroll page
    Then I can choose to continue with Google
    When I am signed in and open the enroll page
    Then Google is not offered

  # US-W3
  Scenario: ENROLL-17 - Google from the enroll page returns to it             (specified)
    # The test fakes Google. The real thing can only be proven on the course
    # address, once Google returns there.
    Given I am not signed in
    And I am on the enroll page
    When I continue with Google and it succeeds
    Then I am signed in
    And I am on the enroll page
    And I see the enrollment questions without account boxes

  # US-W1
  Scenario: ENROLL-18 - The enroll page and my course page fit a phone        (specified)
    Given a phone-width screen
    When I open the enroll page or my course page
    Then the page does not scroll sideways
    And the submit button can be reached

  Scenario: ENROLL-19 - The enroll page says what it is                       (specified)
    When I open the enroll page
    Then its heading is "Enroll"
    And a welcome line under it invites me to fill in the form
    And nothing on the page says "about you"
    And nothing on the page asks my age

  # US-W3
  Scenario: ENROLL-20 - A refused guest form creates nothing and keeps what I typed (specified)
    Given I am not signed in and on the enroll page
    When I submit with a password shorter than 8 characters, or passwords that do not match, or no pledge
    Then I am told what to fix
    And no account and no enrollment are created
    And I am not signed in
    And my name, email, goal and stage of life are still there
    And the password boxes are empty

  # US-W3
  Scenario: ENROLL-21 - An email that already has an account                  (specified)
    Given I am not signed in and on the enroll page
    When I submit with an email that already has an account
    Then I am told to sign in instead
    And no account and no enrollment are created

  # US-W3
  Scenario: ENROLL-22 - Signing in from the enroll page returns to it         (specified)
    Given I have an account
    And I am not signed in and on the enroll page
    When I follow the sign-in link and sign in
    Then I am on the enroll page
    And I see the enrollment questions without account boxes

  Scenario: ENROLL-23 - The enroll page looks like the other course pages     (specified)
    When I open the enroll page
    Then it has the course header and footer
    And its submit button is the shared course button
    And its colors, fonts and corners are the course's named ones

  Scenario: ENROLL-24 - The enroll form limits submissions                    (specified)
    Given I am not signed in and on the enroll page
    When the form is submitted more than 10 times in one minute
    Then the submissions after the tenth are refused
    And no account is created by them

  # US-W3
  Scenario: ENROLL-26 - Google with an email that has a password account, from the enroll page (specified)
    # The case from the meeting of 2026-12-15. Google is refused on purpose
    # (AUTH-38); the page saved before Google is kept through the refusal.
    Given an account with a password exists for my email
    And I am not signed in and on the enroll page
    When I continue with Google using that email
    Then I am on the sign-in page
    And I see a message telling me to sign in with my password
    And I am not signed in
    When I sign in with my password
    Then I am on the enroll page
    And I see the enrollment questions without account boxes

  Scenario: ENROLL-25 - The enroll page is ready for a second language        (specified)
    When the enroll page template is read
    Then it holds no English words typed into it
    And it uses no left or right spacing, border or alignment classes
    And its email and password boxes are left-to-right
    And its name, goal and stage of life boxes take their direction from what is typed
```
