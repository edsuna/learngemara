# Enrolling in the course

Enrolling is how a person joins the course. It is separate from having an account: anyone with an
account can use the tool without ever enrolling. Enrolling absorbs signing in, so a stranger signs up
as part of enrolling, and someone who already uses the tool enrolls without being asked to sign in
again.

A person enrolls once. That one enrollment covers every course, and the database enforces it with a
unique index on the user.

## The flow

`/enroll` on the course address decides where a person goes:

| Who | Goes to |
|---|---|
| Not signed in | The register page, then the intake form |
| Signed in, not enrolled | The intake form at `/enroll/about-you` |
| Enrolled | Their course page at `/my-course` |

Signing in reuses the existing login, register and Google code. There is no separate sign-in system
for the course. Those pages are shared with the tool, which is why changes to them are recorded in
`auth.md`.

## The intake form

The form asks for the student's goal in their own words, their age, their stage of life, and their
acceptance of the kavod pledge. Only the pledge is required. The goal, age and stage of life are
optional, because the only purpose of asking is to understand who the course serves, and a question
should not stop anyone from enrolling.

The answers are stored and are not shown back to the student at the end of the course. Only the
wording of the goal question and the pledge is expected to change, and it lives in
`lang/en/course.php`.

## Age

The course is not for children under 13. The age box is a plain number box with no hint of that
minimum, because a form that signals the cutoff invites a child to enter a false age. If someone does
enter an age under 13, no enrollment is created and their answers are not stored. Their account is
removed too, unless it holds cases, in which case it is left for a person to handle, because deleting
someone's work should not be automatic.

## My course

`/my-course` is the student's course page. For now it holds only the not-started state. The real
states and the first lesson come with their own specification, and these scenario IDs stay valid when
they do.

---

## Scenarios

```gherkin
Feature: Enrolling

  # US-W3
  Scenario: ENROLL-01 - Enrolling as a guest creates an account, then asks the intake (specified)
    Given I am not signed in
    When I choose Enroll on the course landing page
    Then I am asked to register
    When I register
    Then I am signed in
    And I am on the intake form

  # US-W4
  Scenario: ENROLL-02 - Enrolling while signed in goes straight to the intake (specified)
    Given I am signed in
    And I am not enrolled
    When I choose Enroll on the course landing page
    Then I am not asked to sign in or register
    And I am on the intake form

  # US-W3, US-W4
  Scenario: ENROLL-03 - Completing the intake enrolls me                      (specified)
    Given I am on the intake form
    When I write my goal, accept the pledge and submit
    Then I am enrolled
    And the time I accepted the pledge is recorded
    And I am on my course page in the not-started state

  # US-W3, US-W4
  Scenario: ENROLL-04 - The goal is optional                                  (specified)
    Given I am on the intake form
    When I accept the pledge and submit without a goal
    Then I am enrolled
    And I am on my course page

  # US-W3, US-W4
  Scenario: ENROLL-05 - The goal has a length limit                           (specified)
    Given I am on the intake form
    When I submit a goal longer than 1000 characters
    Then I am told it is too long
    And I am not enrolled

  # US-W3, US-W4
  Scenario: ENROLL-06 - The pledge must be accepted                           (specified)
    Given I am on the intake form
    When I write my goal and submit without accepting the pledge
    Then I am told the pledge is needed
    And I am not enrolled
    And what I already entered is still there

  # US-W3, US-W4
  Scenario: ENROLL-07 - Age and stage of life are optional                    (specified)
    Given I am on the intake form
    When I accept the pledge, leaving age and stage of life empty
    Then I am enrolled
    When another student also gives an age and a stage of life
    Then those answers are stored with their enrollment

  # US-W3, US-W4
  Scenario: ENROLL-08 - The age must be a real age                            (specified)
    Given I am on the intake form
    When I enter an age that is not a number, or is over 120
    Then I am told the age is not valid
    And I am not enrolled

  Scenario: ENROLL-09 - The age box does not reveal the minimum age           (specified)
    When I open the intake form
    Then the age is a plain number box
    And nothing on the form states or hints at a minimum age

  Scenario: ENROLL-10 - Someone under 13 cannot enroll                        (specified)
    Given I am signed in
    And my account holds no cases
    When I enter an age under 13 and submit
    Then I am not enrolled
    And none of my answers are stored
    And my account is removed
    And I am signed out
    And I am told the course is for ages 13 and up

  Scenario: ENROLL-11 - Someone under 13 with cases keeps them for review     (specified)
    Given I am signed in
    And my account holds cases
    When I enter an age under 13 and submit
    Then I am not enrolled
    And none of my answers are stored
    And my account and cases are not removed
    And the application log records that a person needs to review my account
    And I am told the course is for ages 13 and up

  # US-W3, US-W4
  Scenario: ENROLL-12 - Enrolling twice does not enroll me twice              (specified)
    Given I am enrolled
    When I choose Enroll, or open the intake form
    Then I am on my course page
    When the intake form is submitted again
    Then I still have one enrollment
    And my first answers are unchanged

  # US-W5
  Scenario: ENROLL-13 - The intake needs an account, and returns after sign-in (specified)
    Given I am not signed in
    When I open the intake form directly
    Then I am asked to sign in
    When I sign in
    Then I am on the intake form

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
    Then I am on the intake form

  # US-W3
  Scenario: ENROLL-16 - The register page offers Google                       (specified)
    When I open the register page, from the course or from the tool
    Then I can choose to continue with Google

  # US-W3
  Scenario: ENROLL-17 - Google during enrolling returns to the intake         (specified)
    # The test fakes Google. The real thing can only be proven on the live
    # course address, once Google allows that address.
    Given I chose Enroll and I am not signed in
    When I continue with Google and it succeeds
    Then I am signed in
    And I am on the intake form

  # US-W1
  Scenario: ENROLL-18 - The intake and my course page fit a phone             (specified)
    Given a phone-width screen
    When I open the intake form or my course page
    Then the page does not scroll sideways
    And the submit button can be reached
```
