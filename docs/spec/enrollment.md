# Enrolling in the course

Enrolling is how a person joins the course. It is separate from having an account on the tool's
address: anyone with an account can use the tool without ever enrolling.

A person enrolls once. That one enrollment covers every course, and the database enforces it with a
unique index on the user.

## Signed in on the course means enrolled (2026-12-23)

David, agreed by Avigail in the meeting of 2026-12-22 [01:01:48–01:02:55]: the enroll page holds
nothing other than sign in, "Continue with Google, or sign up". The questions move to the first
lesson. Avigail, 2026-12-23: the pledge moves to the first lesson too.

So nothing is left to answer before joining, and the rule is one sentence: **whoever is signed in on
the course address is enrolled.** It does not matter which door they used: signing up on the enroll
page, the sign-in pop-up, the sign-in page, Google, or a new password from a reset link. The same
person gets the same result whichever way they sign in.

In plain words for David: a tool user who signs in on the course address, even only to look around,
becomes a student of the course. Signing in on the tool's own address enrolls no one.

How it is done: on the course pages a person reads, a signed-in person with no enrollment gets one
before the page is drawn. Those pages are the landing page, the plain pages (privacy, contact,
accessibility), My course and the enroll page. The sign-in page and the two reset screens are guest
pages: they enroll nobody by themselves. Whoever signs in through them is sent on to one of the pages
above, and is enrolled there. The new enrollment has no stage of life, no goal and no pledge date; the first lesson
asks for them. It is never made for someone not signed in, never on the design click-through
(`/screens`), and never on the tool's address.

Two pages loading at the same moment cannot make two enrollments. The database allows one
enrollment per user (the unique index on `user_id`), and the enrollment is made with
"create, or take the one that is already there": the second page meets the index and takes the
first page's row instead of failing.

| Who presses Enroll | What they get |
|---|---|
| New, not signed in | The enroll page. Sign up or Google: account made, signed in, enrolled, on My course |
| Has an account, not signed in | The enroll page. Sign in (the pop-up) or Google: signed in, enrolled, on My course |
| Signed in, never enrolled | Enrolled on arrival, so Enroll leads straight to My course |
| Enrolled, not signed in | The enroll page. Sign in: on My course |
| Enrolled and signed in | No page: straight to My course |

## The page

`/enroll` on the course address, in the course layout with the shared course parts. Only someone not
signed in sees it. In this order:

1. The heading "Enroll in the free Gemara course", and under it "Create an account to begin learning
   and save your progress."
2. "Continue with Google".
3. "or sign up with your email", then name, email, password and confirm password, and the Enroll
   button.
4. "Already have an account? Sign in". Sign in opens the sign-in pop-up over this page
   (`course-signin.md`). Without a script it is a plain link to the sign-in page, which brings the
   person back here, and from here to My course.
5. One line under the form: "We do not sell your data or share it for advertising. Read our Privacy
   Policy."

There is no stage of life, no goal, no pledge and no choice of modes on this page.

On a phone the page keeps the text size and has less empty space, so the Google button and the first
box show without scrolling.

## Google

"Continue with Google" makes an account from Google, or signs in to the one Google already made, and
comes back to the enroll page, which sends an enrolled person on to My course.

If Google refuses because the email already has a password account (AUTH-38), the person comes back
to the enroll page with that message beside "Sign in". They do not meet the sign-in page.

## When the form is refused

Nothing is created, and the name and email typed are still there; the password boxes are empty.
Each message sits next to its box, larger than the small print, on a tinted panel with a colored edge.
The first box with a problem is focused when the page comes back, with no script.

An email that already has an account is told to sign in instead, with the Sign in that opens the
pop-up.

## The questions, now in the first lesson

Stage of life, the goal and the pledge are asked in the first lesson (`course-screens.md`, The first
lesson). Their wording keys stay in `lang/en/course.php` for it.

They are stored where they were: `enrollments.life_stage`, `enrollments.goal_text` and
`enrollments.pledge_at`. One database change: `pledge_at` may now be empty, meaning the person has not
yet taken the pledge. It lands alone, before anything else. Going back makes it required again only
if no enrollment is missing a pledge date; otherwise it stops with a message. It never invents a
pledge date.

People enrolled before this change keep their row, their stage of life, their goal and their pledge
date. Nothing is deleted.

## Safety

The form is open to people who are not signed in, so it takes at most 10 submissions a minute from
one person. A successful sign-up renews the session. Everything is checked before anything is
created.

## Ready for Hebrew later

Every word a person reads comes from `lang/en/course.php`; spacing and alignment use start and end
classes; links are built from route names; the name box takes `dir="auto"`; email and password boxes
stay left-to-right. Nothing Hebrew is built now.

## My course

`/my-course` is the student's course page. Its states are specified in `course-screens.md`.

## Retired scenarios

These IDs are retired and are not reused:

- ENROLL-08, ENROLL-09, ENROLL-10 and ENROLL-11 described the age question and the refusal for ages
  under 13. The age question was removed (meeting 2026-12-15).
- ENROLL-13 said the intake form needs an account. The enroll page is open to people who are not
  signed in.
- ENROLL-04 and ENROLL-05 described the goal question. It moves to the first lesson (Avigail,
  2026-12-22).
- ENROLL-22 described the "Sign in to enroll" link that left the page (Avigail, 2026-12-22).
- ENROLL-02, ENROLL-03, ENROLL-06, ENROLL-07 and ENROLL-32 described the questions and the pledge on
  the enroll page, and the "Complete your enrollment" page for someone signed in. The questions and
  the pledge move to the first lesson, and someone signed in is already enrolled (meeting
  2026-12-22 [01:01:48]; the pledge: Avigail, 2026-12-23). ENROLL-33 replaces them.
- ENROLL-15 sent a signed-in person who was not enrolled from My course to the enroll page. A
  signed-in person is enrolled on arrival, so the case no longer exists. ENROLL-33 covers it.
- ENROLL-17 described Google carrying the answers. There are no answers to carry. ENROLL-36 covers
  Google.
- ENROLL-27, ENROLL-28, ENROLL-29 and ENROLL-30 described the "I have an account" mode. Sign in is
  now the pop-up (Avigail, 2026-12-23), opened from the enroll page (ENROLL-35); the sign-in
  scenarios cover what it does.

---

## Scenarios

```gherkin
Feature: Enrolling

  # US-W3
  Scenario: ENROLL-01 - A new person signs up and enrolls in one press        (specified)
    Given I am not signed in
    When I choose Enroll on the course landing page
    Then I am on the enroll page
    And I see boxes for my name, email and password
    When I fill them in and press Enroll
    Then I have an account
    And I am signed in
    And I am enrolled, with no stage of life and no pledge date yet
    And I am on my course page

  # US-W3, US-W4
  Scenario: ENROLL-12 - Enrolled, I am never enrolled twice                   (specified)
    Given I am enrolled and signed in
    When I choose Enroll, or open the enroll page
    Then I am on my course page
    And I still have one enrollment, with my first answers unchanged

  # US-W8
  Scenario: ENROLL-14 - My course page needs an account, and returns after sign-in (specified)
    Given I am enrolled
    And I am not signed in
    When I open my course page directly
    Then I am asked to sign in
    When I sign in
    Then I am on my course page

  # US-W3
  Scenario: ENROLL-16 - Google comes first                                    (specified)
    Given I am not signed in
    When I open the enroll page
    Then "Continue with Google" comes before the sign-up boxes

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
    And "or sign up with your email" stands between Google and the sign-up boxes
    And nothing on the page says "about you"
    And nothing on the page asks my age

  # US-W3
  Scenario: ENROLL-20 - A refused form creates nothing, keeps what I typed and shows the first problem (specified)
    Given I am not signed in and on the enroll page
    When I submit with a password shorter than 8 characters, or passwords that do not match, or no name
    Then I am told what to fix, next to the box, on a tinted panel
    And the first box with a problem is focused
    And no account and no enrollment are created
    And I am not signed in
    And my name and email are still there
    And the password boxes are empty

  # US-W3
  Scenario: ENROLL-21 - An email that already has an account                  (specified)
    Given I am not signed in and on the enroll page
    When I sign up with an email that already has an account
    Then I am told to sign in instead
    And no account and no enrollment are created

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

  Scenario: ENROLL-25 - The enroll page is ready for a second language        (specified)
    When the enroll page template is read
    Then it holds no English words typed into it
    And it uses no left or right spacing, border or alignment classes
    And its email and password boxes are left-to-right
    And its name box takes its direction from what is typed

  # US-W3
  Scenario: ENROLL-26 - Google refuses an email with a password account, and I stay on the enroll page (specified)
    # The case from the meeting of 2026-12-15. The test fakes Google.
    Given an account with a password exists for my email
    And I am not signed in and on the enroll page
    When I continue with Google using that email
    Then I am on the enroll page
    And I see a message telling me to sign in with my password, beside "Sign in"
    And I am not signed in

  # US-W1
  Scenario: ENROLL-31 - On a phone, the page starts without empty space       (specified)
    Given a phone-width screen
    When I open the enroll page not signed in
    Then the Google button and the first sign-up box show without scrolling

  # US-W3, US-W4
  Scenario: ENROLL-33 - Signed in on the course address means enrolled        (specified)
    Given I have an account and have never enrolled
    And I am signed in on the course address
    When I open the landing page, a plain page, my course page or the enroll page
    Then I am enrolled, with no stage of life, no goal and no pledge date
    And the top bar shows My course
    Given another person signed in who has never enrolled
    When they open only the privacy page
    Then they are enrolled
    When I choose Enroll
    Then I am on my course page

  Scenario: ENROLL-34 - No enrollment for a guest, on the click-through or on the tool's address (specified)
    Given I am not signed in
    When I open course pages
    Then no enrollment is made
    Given I am signed in and have never enrolled
    When I open a click-through screen
    Then no enrollment is made
    When I open a page on the tool's address
    Then no enrollment is made
    When I open the sign-in page or a reset screen
    Then that page by itself makes no enrollment

  Scenario: ENROLL-35 - The enroll page holds only sign in and sign up        (specified)
    When I open the enroll page not signed in
    Then I see "Continue with Google", the sign-up boxes and "Already have an account? Sign in"
    And there is no stage of life, no goal, no pledge and no choice of modes
    When I choose Sign in
    Then the sign-in pop-up opens over the enroll page
    When I sign in there
    Then I am enrolled and on my course page
    Given I have no script
    When I choose Sign in
    Then I am on the sign-in page
    When I sign in
    Then I am enrolled and on my course page

  # US-W3
  Scenario: ENROLL-36 - Google from the enroll page enrolls me                (specified)
    # The test fakes Google. The real thing can only be proven on the course
    # address with the real Google.
    Given I am not signed in and on the enroll page
    When I continue with Google and it succeeds
    Then I am signed in
    And I am enrolled
    And I am on my course page

  Scenario: ENROLL-37 - Two pages at once make one enrollment                 (specified)
    Given I am signed in and have never enrolled
    When two course pages are opened at the same moment
    Then I have exactly one enrollment
    And neither page fails

  Scenario: ENROLL-38 - People enrolled before keep their answers             (specified)
    Given I enrolled before this change, with a stage of life, a goal and a pledge date
    When I sign in and open course pages
    Then my stage of life, goal and pledge date are unchanged
    And a person enrolled now has an empty pledge date until the first lesson

  Scenario: ENROLL-39 - The pledge date may be empty, and going back never invents one (specified)
    When the database change is applied
    Then an enrollment can be stored without a pledge date
    When it is rolled back while every enrollment has a pledge date
    Then the pledge date is required again
    When it is rolled back while an enrollment has no pledge date
    Then the rollback stops with a message
    And no pledge date is filled in
```
