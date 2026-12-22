# Signing in on the course

The course has its own sign-in page, at `/sign-in` on the course address. It looks like the other
course pages (David, meeting 2026-12-15: sign-up and sign-in should have "the look and feel of the
other screens"). It signs a person into the same account the tool uses: there is one set of users.

The tool's own login page stays as it is for tool users. Only the course address changes.

## The page

The page is for people coming back. It is titled "Sign in", with "Welcome back. Sign in to your
account." under it, and has:

- email and password boxes, and "Keep me signed in";
- a Sign in button;
- a "Continue with Google" button;
- a "Forgot your password?" link;
- for someone with no account, "Enroll for free".

It carries no data paragraph (Avigail, 2026-12-22; see `site-pages.md`). The top bar shows no "Sign
in" button while on this page.

Every word comes from `lang/en/course.php`, it is built from the shared course parts, and it follows
the same rules as the enroll page so a Hebrew version can come later (see `enrollment.md`).

## Where it returns

After signing in, a person is back on the page they were heading for:

| Came from | Returns to |
|---|---|
| "Sign in" in the top bar of a course page | That page |
| My course, opened while signed out | My course |
| Nothing saved | The course landing page |

The returning page is always on the course address. An address from anywhere else is ignored and the
person goes to the landing page. Someone already signed in who opens `/sign-in` goes straight to where
it would have returned them.

Someone with no account who continues with Google here gets an account made from Google, is signed
in, and is on the page they were heading for. They are not enrolled: enrolling stays on the enroll
page.

## Every course door leads here

On the course address, every way to sign in leads to this page, not to the tool's login page:

- the top bar's "Sign in";
- My course, opened while signed out;
- Google refusing an email that already has a password account (AUTH-38), and a Google sign-in
  that fails (AUTH-36), when the person started from this page. Their message shows here. Started
  from the enroll page, they stay on the enroll page (`enrollment.md`).

The enroll page has its own "I have an account" mode, so it no longer sends anyone here.

The tool's login page on the tool's own address is unchanged.

## When signing in fails

- A wrong password and an unknown email give the same message, so the page does not tell a stranger
  which emails have accounts: "We couldn't sign you in. Please check your email and password and try
  again." It shows above the email and password boxes, because it is about the pair.
- An account made through Google has no password that works. Its owner is told to continue with
  Google, or to reset the password to set one. This matches the tool's login today (AUTH-37).
- An empty or malformed email, or an empty password, is named.
- The email typed is kept; the password box is empty.

Because the form guards accounts, it takes at most 10 attempts a minute from one person.

## Forgot password

Today the tool has a "Forgot your password?" page. It emails a link; following it sets a new
password, signs the person in and sends them to `/` on the address they used. On the course
address `/` is the course landing page.

The course sign-in page links to that existing page on the course address. The person ends on the
course landing page, signed in. The reset pages keep the tool's look for now. Whether email is
actually sent from the course server is not checked by these tests.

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
    Then I am on the course sign-in page
    When I sign in
    Then I am back on the page I was on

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
    When I open the sign-in page asking to return to an address outside the course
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
    Given I am on the course sign-in page
    When the form is submitted more than 10 times in one minute
    Then the attempts after the tenth are refused
    And I am not signed in by them

  Scenario: SIGNIN-12 - A forgotten password leads back to the course         (specified)
    Given I am on the course sign-in page
    When I follow the forgotten-password link
    Then I am on the password reset page on the course address
    When I set a new password from the emailed link
    Then I am signed in
    And I am on the course landing page

  Scenario: SIGNIN-13 - The tool's login page is unchanged                    (specified)
    When I open "/login" on the tool's address
    Then I see the tool's login page as before

  Scenario: SIGNIN-14 - The sign-in page is ready for a second language       (specified)
    When the sign-in page template is read
    Then it holds no English words typed into it
    And it uses no left or right spacing, border or alignment classes
    And its email and password boxes are left-to-right

  # US-W5
  Scenario: SIGNIN-16 - A new person through Google gets an account, not an enrollment (specified)
    # The test fakes Google.
    Given I have no account
    And I am on the course sign-in page, heading for a course page
    When I continue with Google and it succeeds
    Then I have an account
    And I am signed in
    And I am on the page I was heading for
    And I am not enrolled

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
```
