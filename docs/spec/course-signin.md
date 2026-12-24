# Signing in on the course

The course signs a person into the same account the tool uses: there is one set of users. It looks
like the other course pages (David, meeting 2026-12-15: sign-up and sign-in should have "the look and
feel of the other screens").

The tool's own login page stays as it is for tool users. Only the course address changes.

Signing in on the course address enrolls the person (`enrollment.md`). This holds for every way in:
the pop-up, the sign-in page, Google, and a new password from a reset link.

## The pop-up (Avigail, 2026-12-23)

In the meeting of 2026-12-22 Avigail found the sign-in page still too big, and David suggested a
pop-up, which is smaller and leaves the person where they were [00:57:33–00:58:46]. Avigail ruled on
2026-12-23: sign in is a pop-up.

"Sign in" in the top bar of a course page opens a pop-up over the page. It is the browser's own
dialog: no library. It holds, in this order:

- the heading "Sign in" and a close button;
- "Continue with Google";
- "Or sign in with your email:", the email and password boxes, and "Keep me signed in";
- "Forgot your password?";
- the Sign in button;
- for someone with no account, "No account yet? Enroll for free". In the pop-up it switches to the
  Enroll pop-up without leaving the page (`enrollment.md`, ENROLL-42); on the enroll page it closes the
  pop-up and puts the cursor in the page's name box; on the sign-in page it is a link to the enroll page.

It has no welcome line and no data line.

- When it opens, the cursor is in its first box and the page behind cannot be clicked or reached with
  the keyboard. A screen reader announces it by its heading.
- After the pop-up's last control, Tab goes to the browser's own controls, such as the address bar,
  and the next Tab comes back to the pop-up's first control. This is how the browser's dialog works
  everywhere; the page behind is never reached.
- Escape or the close button closes it, and the cursor goes back to "Sign in".
- Signing in reloads the page the person was on, signed in. Opened from the enroll page, it leads to
  My course.
- A wrong password, an unknown email or an empty box sends the form, and the page comes back with the
  pop-up open again and the message in it. The email typed is still there, the password box is empty,
  and the cursor is in the email box. The page behind reloads once. Closing it then puts the cursor on
  "Sign in" in the top bar, since the reload has replaced whatever button first opened it.
- Google from the pop-up returns to the page the person was on.
- On a phone the pop-up fits the screen's width. If the keyboard covers part of it, it scrolls
  inside itself, and its close button can always be reached.

Without a script, "Sign in" is a plain link to the sign-in page, as before.

There is no pop-up on the sign-in page itself, for someone signed in, or on the design click-through,
whose top bar shows a sample student with a Sign out that does nothing (SCREENS-08). That bar stays
exactly as it is.

## The sign-in page

`/sign-in` stays. It is where every "please sign in" lands: My course opened while signed out, Google's
refusal or failure, and the Sign in link when there is no script. It is titled "Sign in", with
"Welcome back. Sign in to your account." under it, and holds the same form as the pop-up, from one
shared part. It carries no data paragraph (Avigail, 2026-12-22; see `site-pages.md`). The top bar
shows no "Sign in" button while on this page.

Every word comes from `lang/en/course.php`, it is built from the shared course parts, and it follows
the same rules as the enroll page so a Hebrew version can come later (see `enrollment.md`).

## Where it returns

After signing in, a person is back on the page they were heading for:

| Came from | Returns to |
|---|---|
| "Sign in" in the top bar of a course page, pop-up or page | That page |
| "Sign in" on the enroll page | My course |
| "Sign in" at the top of the Enroll pop-up, on any page | My course |
| My course, opened while signed out | My course |
| Nothing saved | The course landing page |

The returning page is always on the course address. An address from anywhere else is ignored and the
person goes to the landing page. Someone already signed in who opens `/sign-in` goes straight to where
it would have returned them.

Someone with no account who continues with Google gets an account made from Google, is signed in,
enrolled, and on the page they were heading for.

## Every course door leads here

On the course address, every way to sign in leads to the pop-up or this page, not to the tool's
login page:

- the top bar's "Sign in" (the pop-up; the page without a script);
- My course, opened while signed out (the page);
- Google refusing an email that already has a password account (AUTH-38), and a Google sign-in
  that fails (AUTH-36), when the person did not start from the enroll page. Their message shows here.
  Started from the enroll page, they stay on the enroll page (`enrollment.md`).

The tool's login page on the tool's own address is unchanged.

## When signing in fails

- A wrong password and an unknown email give the same message, so the form does not tell a stranger
  which emails have accounts: "We couldn't sign you in. Please check your email and password and try
  again." It shows above the email and password boxes, because it is about the pair.
- An account made through Google has no password that works. Its owner is told to continue with
  Google, or to reset the password to set one. This matches the tool's login today (AUTH-37).
- An empty or malformed email, or an empty password, is named.
- The email typed is kept; the password box is empty.

Because the form guards accounts, it takes at most 10 attempts a minute from one person, from the
pop-up and the page together.

## Forgot password

"Forgot your password?" leads to the course's own reset screens (`course-reset.md`).

## Database

No database change.

---

## Scenarios

```gherkin
Feature: Signing in on the course

  # US-W5
  Scenario: SIGNIN-01 - The course has its own sign-in page                   (specified)
    Given I am not signed in
    When I open "/sign-in" on the course address
    Then its heading is "Sign in"
    And under it "Welcome back. Sign in to your account."
    And I see boxes for my email and password, and a way to stay signed in
    And I can continue with Google
    And I see "Enroll for free" for people with no account
    And I see a link for a forgotten password
    And there is no data paragraph
    And it has the course header and footer, and the shared course button

  # US-W5
  Scenario: SIGNIN-02 - Signing in from the top bar returns to that page      (specified)
    Given I am not signed in
    And I am on a course page
    When I choose "Sign in" in the top bar
    Then the sign-in pop-up opens over that page
    When I sign in
    Then I am back on the page I was on, signed in

  # US-W5
  Scenario: SIGNIN-03 - Every course door leads to the course sign-in page    (specified)
    Given I am not signed in
    When I open my course page
    Then I am on the course sign-in page, not the tool's login page

  # US-W5
  Scenario: SIGNIN-04 - Nothing saved returns to the landing page             (specified)
    Given I am not signed in
    When I open "/sign-in" directly and sign in
    Then I am on the course landing page

  Scenario: SIGNIN-05 - Only a course page is a place to return to            (specified)
    Given I am not signed in
    When I open the sign-in page, or send the pop-up, asking to return to an address outside the course
    And I sign in
    Then I am on the course landing page

  Scenario: SIGNIN-06 - Someone signed in is not asked again                  (specified)
    Given I am signed in
    When I open "/sign-in" from a course page, or from my course page
    Then I am on the page it would have returned me to
    When I open "/sign-in" with nothing saved
    Then I am on the course landing page

  # US-W5
  Scenario: SIGNIN-07 - A wrong password and an unknown email look the same   (specified)
    Given I am on the course sign-in page
    When I sign in with a wrong password
    Then I see "We couldn't sign you in. Please check your email and password and try again."
    And it stands above the email and password boxes
    And I am not signed in
    And the email I typed is still there and the password box is empty
    When I sign in with an email that has no account
    Then I see the same message

  Scenario: SIGNIN-08 - An account made through Google is told how to sign in (specified)
    Given my account was made through Google
    And I am on the course sign-in page
    When I sign in with my email and any password
    Then I am told to continue with Google, or to reset my password to set one
    And I am not signed in

  Scenario: SIGNIN-09 - Missing or malformed answers are named                (specified)
    Given I am on the course sign-in page
    When I submit without an email, with a malformed email, or without a password
    Then I am told what is missing
    And I am not signed in

  Scenario: SIGNIN-10 - Google's refusal and failure show on the course page  (specified)
    # The test fakes Google.
    Given I am not signed in on the course address
    When Google refuses my email because it has a password account
    Then I am on the course sign-in page
    And I see the message telling me to sign in with my password
    When a Google sign-in fails
    Then I am on the course sign-in page
    And I see the message that Google sign-in did not complete

  Scenario: SIGNIN-11 - The sign-in form limits attempts                      (specified)
    Given I am not signed in on the course address
    When the sign-in form is sent more than 10 times in one minute, from the pop-up or the page
    Then the attempts after the tenth are refused
    And I am not signed in by them

  Scenario: SIGNIN-12 - A forgotten password leads to the course's reset screen (specified)
    Given I am in the sign-in pop-up or on the course sign-in page
    When I follow "Forgot your password?"
    Then I am on the course's reset screen on the course address

  Scenario: SIGNIN-13 - The tool's login page is unchanged                    (specified)
    When I open "/login" on the tool's address
    Then I see the tool's login page as before

  Scenario: SIGNIN-14 - The sign-in page and pop-up are ready for a second language (specified)
    When the sign-in page, the pop-up and their shared form are read
    Then they hold no English words typed into them
    And they use no left or right spacing, border, alignment or position classes
    And their email and password boxes are left-to-right

  # US-W5
  Scenario: SIGNIN-16 - A new person through Google gets an account and an enrollment (specified)
    # The test fakes Google.
    Given I have no account
    And I am signed out on a course page
    When I continue with Google from the sign-in pop-up and it succeeds
    Then I have an account
    And I am signed in and enrolled
    And I am back on the page I was on

  Scenario: SIGNIN-17 - No Sign in button on the sign-in page                (specified)
    When I open the course sign-in page
    Then the top bar shows no "Sign in" button
    When I open any other course page not signed in
    Then the top bar shows "Sign in"

  # US-W1
  Scenario: SIGNIN-15 - The sign-in page fits a phone                         (specified)
    Given a phone-width screen
    When I open the course sign-in page
    Then the page does not scroll sideways
    And the Sign in button can be reached

  # US-W5
  Scenario: SIGNIN-18 - The pop-up works with the keyboard and a screen reader (specified)
    Given I am not signed in on a course page
    When I choose "Sign in" with the keyboard
    Then a dialog named "Sign in" opens
    And the cursor is in its first box
    And Tab never reaches the page behind: it stays in the dialog or goes to the browser's own controls and back
    And the page behind cannot be clicked
    When I press Escape
    Then the dialog is closed and the cursor is on "Sign in"
    When I open it again and press its close button
    Then the dialog is closed and the cursor is on "Sign in"

  # US-W5
  Scenario: SIGNIN-19 - A wrong password keeps me in the pop-up               (specified)
    Given the sign-in pop-up is open on a course page
    When I sign in with a wrong password
    Then I am on the same page with the pop-up open
    And I see "We couldn't sign you in. Please check your email and password and try again." inside it
    And the email I typed is still there, the password box is empty and the cursor is in the email box
    And I am not signed in
    When I sign in from the pop-up with no password
    Then the pop-up is open with the message that the password is missing

  Scenario: SIGNIN-20 - Without a script, Sign in reaches the sign-in page    (specified)
    Given scripts are off
    And I am not signed in on a course page
    When I choose "Sign in" in the top bar
    Then I am on the course sign-in page
    When I sign in
    Then I am back on the page I was on

  Scenario: SIGNIN-21 - Where the pop-up is not                               (specified)
    When I open the course sign-in page
    Then there is no sign-in pop-up on it
    When I am signed in on a course page
    Then there is no sign-in pop-up
    Given the screens setting is on
    When I open a click-through screen
    Then there is no sign-in pop-up
    And the top bar still shows the sample name, My course and a Sign out that sends nothing

  # US-W1
  Scenario: SIGNIN-22 - The pop-up fits a phone                               (specified)
    Given a phone-width screen
    When I open the sign-in pop-up
    Then it is no wider than the screen and the page does not scroll sideways
    And its close button and its Sign in button can be reached
    When the screen is too short for the whole pop-up
    Then the pop-up scrolls inside itself and its close button stays reachable
```
