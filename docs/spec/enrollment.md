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
| New, not signed in | The Enroll pop-up. Sign up or Google: account made, signed in, enrolled, on My course |
| Has an account, not signed in | The Enroll pop-up. "Sign in" at its top switches to the sign-in pop-up; signing in, or Google: signed in, enrolled, on My course |
| Signed in, never enrolled | Enrolled on arrival, so Enroll leads straight to My course |
| Enrolled, not signed in | The Enroll pop-up. Sign in: on My course |
| Enrolled and signed in | No pop-up: Enroll is "Go to my course" |

Avigail, 2026-12-24: "If I'm already signed in, enroll is just one click and nothing happens, right?" It is:
signed in, Enroll leads straight to My course.

## The Enroll pop-up (Avigail, 2026-12-24)

Avigail, 2026-12-24: "Both enroll and sign in should be pop-up windows." And: "if I'm not signed in, but
I do have an account, so enroll should be a pop-up window, and I should be clear already have an
account. It should be on top, not on the bottom." She keeps the name: "we call it enroll, but that's
fine."

Every Enroll button on a course page opens the Enroll pop-up over the page for someone not signed in:
the landing page's button near the top, the one under its numbered boxes (`course-landing.md`,
COURSE-27) and the one in its closing panel. It is the browser's own
dialog, like the sign-in pop-up (`course-signin.md`), and is a second dialog beside it. It holds, in
this order:

1. The heading "Enroll in the free Gemara course" and a close button. No welcome line.
2. "Already have an account? Sign in".
3. "Continue with Google".
4. "or sign up with your email", then name, email, password and confirm password, and the Enroll
   button.
5. The one line: "We do not sell your data or share it for advertising. Read our Privacy Policy."

- When it opens, the cursor is in its first box, the name box, and the page behind cannot be reached.
  A screen reader announces it by its heading.
- "Sign in" at its top switches to the sign-in pop-up without leaving the page: the Enroll pop-up
  closes, the sign-in pop-up opens, is announced by its own name, and the cursor is in its email box.
  "No account yet? Enroll for free" in the sign-in pop-up switches back the same way.
- Escape or a close button closes whichever is open, and the cursor goes back to the button on the
  page that first opened them.
- Signing up from the pop-up leads to My course, as from the enroll page. Signing in after switching
  from Enroll to Sign in also leads to My course.
- A refused sign-up reloads the page with the Enroll pop-up open and the messages beside their boxes,
  the first box with a problem focused, and the name and email kept. Closing it then puts the cursor on
  the page's first Enroll button, or on the top bar's "Sign in" where the page has none.
- An email that already has an account, typed into the pop-up, is refused like any other problem:
  the pop-up opens again with "An account with this email already exists. Sign in instead." beside the
  email box. "Sign in" at the pop-up's top then switches to the sign-in pop-up with that email already
  in its email box. Any switch from Enroll to sign in carries the email typed, when the sign-in email
  box is still empty.
- Google from the pop-up comes back through the enroll page, and on to My course. If Google refuses an
  email with a password account, the person lands on the enroll page with that message (ENROLL-26), not
  back in the pop-up: David's Google code stays as it is.
- On a laptop the whole pop-up fits the window, down to a window 650 pixels tall inside the browser,
  with no scrolling inside it (Avigail, 2026-12-29, version 3 of the mockup in
  `learngemara-docs/product/design-review/2026-12-29/`). On screens wider than a phone the boxes go two
  to a row, name beside email and password beside confirm; the heading is on one line; "or sign up
  with your email" is a divider line; the Google button is slimmer. The enroll page uses the same form.
- The password box has a "Show" switch (Avigail, 2026-12-29). Pressing it shows the password and its
  confirmation as plain letters; pressing "Hide" turns them back to dots. It only changes what is on
  the screen. Without a script there is no switch. Its label is "Password (8+ characters)".
- The Enroll button is dimmed until the form is complete, and turns full dark the moment it is
  (Avigail, 2026-12-29): a name, an email that looks real (something, "@", something, a dot,
  something), a password of 8 or more characters, and the same password again. It stays pressable:
  pressed early it sends nothing, puts the cursor in the first box that still needs something and shows
  that box's message, with no page reload. The server still checks everything, an email that already
  has an account included. Without a script the button looks and works as before. The same holds on the
  enroll page.
  For passwords that do not match, the cursor goes to the password box, as when the server refuses
  them. Gaps the browser can see no longer reach the server with a script on, so ENROLL-44's reload is
  seen with a refusal only the server can make, such as an email that already has an account.
- On a phone the pop-up is never wider than the screen. Its top row, the heading and the close button,
  stays in view, and the rest scrolls inside it, so with the keyboard up every box and the Enroll button
  can be reached.
- Without a script, every Enroll button is a plain link to the enroll page.

There is no Enroll pop-up on the enroll page itself, on the sign-in page, on the design click-through,
or for anyone signed in. On the enroll page, "Enroll for free" in the sign-in pop-up closes the pop-up
and puts the cursor in the page's name box. On the sign-in page it stays a link to the enroll page.

## The page

`/enroll` on the course address, in the course layout with the shared course parts, for a browser with
no script and for anyone sent here. Only someone not signed in sees it. It holds the same form as the
pop-up, from one shared part, in the same order:

1. The heading "Enroll in the free Gemara course", and under it "Create an account to begin learning
   and save your progress."
2. "Already have an account? Sign in". Sign in opens the sign-in pop-up over this page
   (`course-signin.md`). Without a script it is a plain link to the sign-in page, which brings the
   person back here, and from here to My course.
3. "Continue with Google".
4. "or sign up with your email", then name, email, password and confirm password, and the Enroll
   button.
5. One line under the form: "We do not sell your data or share it for advertising. Read our Privacy
   Policy."

There is no stage of life, no goal, no pledge and no choice of modes on this page.

On a phone the page keeps the text size and has less empty space, so "Sign in", the Google button and
the first box show without scrolling.

## Google

"Continue with Google" makes an account from Google, or signs in to the one Google already made, and
comes back to the enroll page, which sends an enrolled person on to My course.

If Google refuses because the email already has a password account (AUTH-38), the person comes back
to the enroll page with that message beside "Sign in", at the top. They do not meet the sign-in page.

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
    Then the Enroll pop-up opens, or without a script the enroll page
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
  Scenario: ENROLL-16 - Google comes before the sign-up boxes                 (specified)
    Given I am not signed in
    When I open the enroll page
    Then "Already have an account? Sign in" comes first
    And "Continue with Google" comes after it and before the sign-up boxes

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
    And "Already have an account? Sign in" comes before Google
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
    And I see a message telling me to sign in with my password, beside "Sign in" at the top
    And I am not signed in

  # US-W1
  Scenario: ENROLL-31 - On a phone, the page starts without empty space       (specified)
    Given a phone-width screen
    When I open the enroll page not signed in
    Then "Sign in", the Google button and the first sign-up box show without scrolling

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
    Then I see "Already have an account? Sign in", "Continue with Google" and the sign-up boxes, in that order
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

  # US-W3
  Scenario: ENROLL-40 - Every Enroll button opens the Enroll pop-up          (specified)
    Given I am not signed in
    When I choose Enroll near the top of the landing page
    Then the Enroll pop-up opens over the landing page
    And the address does not change
    When I close it and choose Enroll in the closing panel
    Then the Enroll pop-up opens again
    Given I am signed in
    Then the landing page offers "Go to my course" instead, and no Enroll pop-up

  # US-W3
  Scenario: ENROLL-41 - The Enroll pop-up's order                             (specified)
    When I open the Enroll pop-up
    Then its heading is "Enroll in the free Gemara course", with a close button and no welcome line
    And "Already have an account? Sign in" comes first
    And then "Continue with Google"
    And then "or sign up with your email", the name, email, password and confirm boxes, and the Enroll button
    And then the line that we do not sell my data, with the privacy link

  # US-W3, US-W5
  Scenario: ENROLL-42 - Switching between Enroll and sign in without leaving the page (specified)
    Given the Enroll pop-up is open, opened with the keyboard
    Then a dialog named "Enroll in the free Gemara course" is open and the cursor is in the name box
    When I choose "Sign in" at its top
    Then the Enroll pop-up is closed
    And a dialog named "Sign in" is open, with the cursor in the email box
    And the address did not change
    When I choose "Enroll for free" in it
    Then the sign-in pop-up is closed and the Enroll pop-up is open, with the cursor in the name box
    When I press Escape
    Then no pop-up is open and the cursor is on the Enroll button I first chose
    And Tab never reaches the page behind while a pop-up is open

  # US-W3
  Scenario: ENROLL-43 - Signing up, or signing in by way of Enroll, leads to my course (specified)
    Given I am not signed in and the Enroll pop-up is open on the landing page
    When I fill in the sign-up boxes and press Enroll
    Then I have an account, I am signed in and enrolled, and I am on my course page
    Given another person with an account opens the Enroll pop-up and switches to Sign in
    When they sign in
    Then they are enrolled and on my course page
    # A case found in review, 2026-12-24.
    When someone switches the same way and types a wrong password
    Then they are still on the same page, with the sign-in pop-up open and the message in it

  # US-W3
  Scenario: ENROLL-44 - A refused sign-up keeps me in the pop-up              (specified)
    Given the Enroll pop-up is open on the landing page
    When I sign up and the server refuses it, for example because my email already has an account
    Then I am on the landing page with the Enroll pop-up open
    And the message is beside the box, inside the pop-up, on a tinted panel
    And the first box with a problem is focused
    And my name and email are still there and the password boxes are empty
    And no account is created
    And the sign-in pop-up does not show the message
    When I close the pop-up
    Then the cursor is on the landing page's first Enroll button
    Given a page with no Enroll button, such as the privacy page, where a sign-up was refused in the pop-up
    When I close the pop-up
    Then the cursor is on "Sign in" in the top bar

  # US-W3
  Scenario: ENROLL-45 - Google from the Enroll pop-up                         (specified)
    # The test fakes Google.
    Given I am not signed in and the Enroll pop-up is open on the landing page
    When I continue with Google and it succeeds
    Then I am signed in, enrolled and on my course page
    When another person's Google email already has a password account
    Then they land on the enroll page with the message beside "Sign in"

  Scenario: ENROLL-46 - Without a script, Enroll reaches the enroll page      (specified)
    Given scripts are off
    And I am not signed in on the landing page
    When I choose Enroll
    Then I am on the enroll page
    When I sign up there
    Then I am on my course page

  Scenario: ENROLL-47 - Where the Enroll pop-up is not                        (specified)
    When I open the enroll page
    Then there is no Enroll pop-up on it
    And "Enroll for free" in its sign-in pop-up closes the pop-up and puts the cursor in the name box
    When I open the sign-in page
    Then there is no Enroll pop-up, and "Enroll for free" is a link to the enroll page
    When I am signed in on a course page
    Then there is no Enroll pop-up
    Given the screens setting is on
    When I open a click-through screen
    Then there is no Enroll pop-up

  # US-W1
  Scenario: ENROLL-48 - The Enroll pop-up fits a phone                        (specified)
    Given a phone-width screen
    When I open the Enroll pop-up
    Then it is no wider than the screen and the page does not scroll sideways
    And its close button, "Sign in" and the Google button can be reached
    When the screen is too short for the whole pop-up, as with the keyboard up
    Then the pop-up scrolls inside itself, its close button stays in view, and the Enroll button can be reached

  # US-W3, US-W5
  Scenario: ENROLL-49 - An email that already has an account, in the Enroll pop-up (specified)
    Given an account exists for my email
    And the Enroll pop-up is open on the landing page
    When I sign up with that email
    Then I am on the landing page with the Enroll pop-up open
    And beside the email box I am told an account with this email exists and to sign in instead
    And no account is created
    When I choose "Sign in" at the pop-up's top
    Then the sign-in pop-up is open with my email already in its email box

  # US-W1
  Scenario: ENROLL-50 - The Enroll pop-up fits a laptop window                (specified)
    Given a laptop window 1366 pixels wide and 650 tall inside the browser
    When I open the Enroll pop-up
    Then the whole pop-up shows, from its heading to the line about data, with no scrolling inside it
    And the boxes are two to a row: name beside email, password beside confirm
    And the same holds in a window 1280 pixels wide
    Given a phone-width screen
    Then the boxes are one to a row

  # US-W3
  Scenario: ENROLL-51 - A Show switch on the password                         (specified)
    Given I am signing up, in the Enroll pop-up or on the enroll page
    Then beside the password box is a "Show" switch
    When I type a password and press "Show"
    Then I see the password and its confirmation as plain letters, and the switch reads "Hide"
    And a screen reader hears that the switch is pressed
    When I press "Hide"
    Then they are dots again
    Given scripts are off
    Then there is no switch

  # US-W3
  Scenario: ENROLL-52 - The Enroll button is dimmed until the form is complete (specified)
    Given I open the Enroll pop-up, or the enroll page
    Then the Enroll button is dimmed
    When I type "dani@gmail" as my email and fill in the other boxes correctly
    Then the Enroll button is still dimmed
    When I press it
    Then nothing is sent and the page does not reload
    And the cursor is in the email box, with "Please enter your email address." beside it
    When I correct the email to "dani@gmail.com"
    Then the message goes away and the Enroll button is full dark
    When I press it
    Then I am signed up and on my course page
    Given my passwords do not match, or are shorter than 8 characters, or my name is empty
    When I press the dimmed button
    Then the cursor goes to that box, with its message
    Given scripts are off
    Then the Enroll button looks as before and sends the form
```
