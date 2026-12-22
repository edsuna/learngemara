# Enrolling in the course

Enrolling is how a person joins the course. It is separate from having an account: anyone with an
account can use the tool without ever enrolling.

A person enrolls once. That one enrollment covers every course, and the database enforces it with a
unique index on the user.

## One page for every person (Avigail, 2026-12-22)

Whoever presses Enroll meets one page and presses one button. Their words: "all of those users, in
whatever case that they are, should only meet one page within their process."

| Who presses Enroll | What they get |
|---|---|
| New, not signed in | The enroll page in "I'm new" mode. One press: account made, signed in, enrolled, on My course |
| Has an account, never enrolled, not signed in | The same page in "I have an account" mode: email and password with the questions. One press: signed in, enrolled, on My course |
| Signed in, never enrolled | The enroll page with no account part: the questions and the pledge only |
| Enrolled, not signed in, uses "I have an account" | One press: signed in, on My course. Their answers are not stored a second time |
| Enrolled and signed in | No page: straight to My course |

The sign-in page stays for people coming back (`course-signin.md`). The enroll page no longer sends
anyone there.

## The page

`/enroll` on the course address, in the course layout with the shared course parts.

Not signed in, in this order:

1. The heading "Enroll in the free Gemara course", and under it "Create an account to begin learning
   and save your progress."
2. "Continue with Google". It serves both modes below.
3. "or register with your email", then the account part, with a choice of two modes:
   - **I'm new:** name, email, password, confirm password.
   - **I have an account:** email, password, and "Forgot your password?".

   Switching modes changes the boxes in place, with no page load and no script: the choice is a pair of
   radio buttons, which work with the keyboard. "I'm new" is chosen at first. After a refused form, the
   mode the person used is chosen again.
4. The questions, then the pledge, then the Enroll button.

Signed in, never enrolled (for example back from Google): "You're signed in." then the heading
"Complete your enrollment", one line saying the two questions are optional, the questions and pledge,
and the button "Complete enrollment".

On a phone the page keeps the text size and has less empty space, so the Google button and the first
account box show without scrolling.

## Google carries the answers

The Google button sends what the person has typed so far, the goal, the stage of life and the pledge,
along with them. Nothing typed is lost:

- If the pledge was ticked, they come back signed in and enrolled, on My course.
- If not, they come back to the enroll page, signed in, with only the questions, and what they typed
  is still there.
- If they were already enrolled, they come back to My course and the answers are not stored again.

If Google refuses because the email already has a password account (AUTH-38), the person comes back
to the enroll page in "I have an account" mode with that message, and what they typed is still there.
They do not meet the sign-in page.

## The questions

- **Goal:** "What would you like to get out of this course? (optional)", a smaller box than before.
- **Stage of life (optional):** a choice of Student, Working, Retired, or Other. Other opens a short box
  where the person can say it in their own words, also optional.
- **The pledge:** the wording stays. It is marked "(Required)".

Only the pledge is required. The goal and stage of life are optional, because a question should not
stop anyone from enrolling.

The stage of life is stored in the same column as before (`enrollments.life_stage`, up to 100
characters): a fixed code for a listed choice (`student`, `working`, `retired`), and for Other the
person's own words, or `other` when they wrote none. The words a person reads come from
`lang/en/course.php`, so a Hebrew label needs no change to what is stored. No database change.

The page does not ask a person's age (David, meeting 2026-12-15). The self-evaluation questions
belong to the first lesson (meeting 2026-12-15).

## Under the form

One line: "We do not sell your data or share it for advertising. Read our Privacy Policy." The link
leads to the privacy page.

## When a form is refused

Nothing is created and what the person typed is still there apart from the passwords. Each message
sits next to its box and is easy to see: larger than the body text's small print, on a tinted panel
with a colored edge. The first box with a problem is focused when the page comes back, which brings
it into view, with no script.

In "I have an account" mode, a wrong password or an unknown email gives one message above the email
and password boxes, the same as the sign-in page: "We couldn't sign you in. Please check your email and
password and try again." An account made through Google is told to continue with Google.

## Safety

The form is open to people who are not signed in, so it takes at most 10 submissions a minute from one
person. That limit also covers "I have an account". A successful sign-in renews the session. Everything
is checked before anything is created.

## Ready for Hebrew later

Every word a person reads comes from `lang/en/course.php`; spacing and alignment use start and end
classes; links are built from route names; free-text boxes take `dir="auto"`; email and password boxes
stay left-to-right. Nothing Hebrew is built now.

## My course

`/my-course` is the student's course page. Its states are specified in `course-screens.md`.

## Retired scenarios

These IDs are retired and are not reused:

- ENROLL-08, ENROLL-09, ENROLL-10 and ENROLL-11 described the age question and the refusal for ages
  under 13. The age question was removed (meeting 2026-12-15).
- ENROLL-13 said the intake form needs an account. The enroll page is open to people who are not
  signed in.
- ENROLL-22 described the "Sign in to enroll" link that left the page. The link is gone: "I have an
  account" on the same page replaces it (Avigail, 2026-12-22). ENROLL-28 covers what replaces it.

---

## Scenarios

```gherkin
Feature: Enrolling

  # US-W3
  Scenario: ENROLL-01 - A new person creates the account and enrolls in one press (specified)
    Given I am not signed in
    When I choose Enroll on the course landing page
    Then I am on the enroll page in "I'm new" mode
    And I see boxes for my name, email and password, and the enrollment questions
    When I fill them in, accept the pledge and press Enroll
    Then I have an account
    And I am signed in
    And I am enrolled
    And I am on my course page

  # US-W4
  Scenario: ENROLL-02 - Signed in, I am asked only to complete my enrollment  (specified)
    Given I am signed in
    And I am not enrolled
    When I choose Enroll on the course landing page
    Then I am on the enroll page
    And I see "You're signed in." and "Complete your enrollment"
    And I am told the two questions are optional
    And I see no account part
    And the button reads "Complete enrollment"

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
  Scenario: ENROLL-07 - Stage of life is an optional choice, with Other in my own words (specified)
    Given I am on the enroll page
    Then stage of life offers Student, Working, Retired and Other
    When I choose none and accept the pledge
    Then I am enrolled with no stage of life
    When another student chooses Working
    Then "working" is stored with their enrollment
    When another student chooses Other and writes "Gap year"
    Then "Gap year" is stored with their enrollment
    When another student chooses Other and writes nothing
    Then "other" is stored with their enrollment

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
  Scenario: ENROLL-16 - Google sits above both modes, for a guest only        (specified)
    Given I am not signed in
    When I open the enroll page
    Then "Continue with Google" comes before the account part
    And it is there whichever mode I choose
    When I am signed in and open the enroll page
    Then Google is not offered

  # US-W3
  Scenario: ENROLL-17 - Google carries my answers                             (specified)
    # The test fakes Google. The real thing can only be proven on the course
    # address with the real Google.
    Given I am not signed in and on the enroll page
    And I have written a goal, chosen a stage of life and ticked the pledge
    When I continue with Google and it succeeds
    Then I am signed in
    And I am enrolled with those answers
    And I am on my course page
    Given another person has written a goal and not ticked the pledge
    When they continue with Google and it succeeds
    Then they are signed in and not enrolled
    And they are on the enroll page with the questions only
    And the goal they wrote is still there

  # US-W1
  Scenario: ENROLL-18 - The enroll page and my course page fit a phone        (specified)
    Given a phone-width screen
    When I open the enroll page or my course page
    Then the page does not scroll sideways
    And the submit button can be reached

  Scenario: ENROLL-19 - The enroll page says what it is                       (specified)
    When I open the enroll page not signed in
    Then its heading is "Enroll in the free Gemara course"
    And under it "Create an account to begin learning and save your progress."
    And "or register with your email" stands between Google and the account part
    And nothing on the page says "about you"
    And nothing on the page asks my age
    And there is no link away to the sign-in page

  # US-W3
  Scenario: ENROLL-20 - A refused form creates nothing, keeps what I typed and shows the first problem (specified)
    Given I am not signed in and on the enroll page
    When I submit with a password shorter than 8 characters, or passwords that do not match, or no pledge
    Then I am told what to fix, next to the box, on a tinted panel
    And the first box with a problem is focused
    And no account and no enrollment are created
    And I am not signed in
    And my name, email, goal and stage of life are still there
    And the password boxes are empty

  # US-W3
  Scenario: ENROLL-21 - An email that already has an account                  (specified)
    Given I am not signed in and on the enroll page in "I'm new" mode
    When I submit with an email that already has an account
    Then I am told to use "I have an account" instead
    And no account and no enrollment are created

  Scenario: ENROLL-23 - The enroll page looks like the other course pages     (specified)
    When I open the enroll page
    Then it has the course header and footer
    And its submit button is the shared course button
    And its colors, fonts and corners are the course's named ones

  Scenario: ENROLL-24 - The enroll form limits submissions                    (specified)
    Given I am not signed in and on the enroll page
    When the form is submitted more than 10 times in one minute, in either mode
    Then the submissions after the tenth are refused
    And no account is created and no one is signed in by them

  Scenario: ENROLL-25 - The enroll page is ready for a second language        (specified)
    When the enroll page template is read
    Then it holds no English words typed into it
    And it uses no left or right spacing, border or alignment classes
    And its email and password boxes are left-to-right
    And its name, goal and stage-of-life boxes take their direction from what is typed

  # US-W3
  Scenario: ENROLL-26 - Google refuses an email with a password account, and I stay on the enroll page (specified)
    # The case from the meeting of 2026-12-15. The test fakes Google.
    Given an account with a password exists for my email
    And I am not signed in and on the enroll page, with a goal written
    When I continue with Google using that email
    Then I am on the enroll page in "I have an account" mode
    And I see a message telling me to sign in with my password
    And the goal I wrote is still there
    And I am not signed in
    When I enter my password, accept the pledge and press Enroll
    Then I am signed in and enrolled, on my course page

  # US-W3
  Scenario: ENROLL-27 - Two modes on one page, without a page load            (specified)
    Given I am not signed in and on the enroll page
    Then "I'm new" is chosen
    When I choose "I have an account" with the keyboard
    Then I see email, password and "Forgot your password?"
    And the name and confirm-password boxes are hidden
    And the page did not load again
    And no script was needed

  # US-W4
  Scenario: ENROLL-28 - "I have an account" signs me in and enrolls me in one press (specified)
    Given I have an account and have never enrolled
    And I am not signed in and on the enroll page
    When I choose "I have an account", enter my email and password, accept the pledge and press Enroll
    Then I am signed in
    And I am enrolled with my answers
    And I am on my course page
    And my session was renewed

  # US-W8
  Scenario: ENROLL-29 - Already enrolled, "I have an account" just signs me in (specified)
    Given I am enrolled with a goal
    And I am not signed in and on the enroll page
    When I choose "I have an account", enter my email and password, write a different goal and press Enroll
    Then I am signed in
    And I am on my course page
    And I still have one enrollment, with my first goal

  Scenario: ENROLL-30 - A wrong password on the enroll page gets the sign-in page's message (specified)
    Given I am on the enroll page in "I have an account" mode
    When I submit a wrong password, or an email with no account
    Then I see "We couldn't sign you in. Please check your email and password and try again." above the email and password boxes
    And I am not signed in and not enrolled
    And "I have an account" is still chosen and my email, goal and stage of life are still there
    When the account was made through Google
    Then I am told to continue with Google

  # US-W1
  Scenario: ENROLL-31 - On a phone, the page starts without empty space       (specified)
    Given a phone-width screen
    When I open the enroll page not signed in
    Then the Google button and the first account box show without scrolling

  Scenario: ENROLL-32 - The pledge is marked as required                     (specified)
    When I open the enroll page
    Then the pledge is marked "(Required)"
    And the goal and stage of life are marked "(optional)"
```
