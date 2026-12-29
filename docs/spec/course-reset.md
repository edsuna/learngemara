# Resetting a password on the course

Avigail told David in the meeting of 2026-12-22 that no email goes out to reset a password
[00:59:03]. The research of 2026-12-23 (`learngemara-docs/product/SIGN-IN-PACKAGE.md`) found that the
reset works in the code and only real email is missing: the mailer falls back to writing the email
into a log. Avigail, 2026-12-22: forgot password must be fixed.

This spec gives the course its own two reset screens, in the course look, on the course address. The
tool's own reset screens on the tool's address stay as they are.

## The two screens

**Ask for a link:** `/password/reset` on the course address. The heading "Reset your password", one line
saying a link will be emailed, an email box and the button "Email me a link". It is reached from
"Forgot your password?" in the sign-in pop-up and on the sign-in page.

**Set a new password:** the link in the email, `/password/reset/{token}` on the course address. The
heading "Set a new password", the email box filled in from the link, new password, confirm password,
and the button "Save new password".

Both are built from the shared course parts, with every word from `lang/en/course.php`, and follow
the same Hebrew-ready rules as the enroll page.

## What each person sees

- **Asking for a link** always gives the same answer, whether or not the email has an account, and
  also when the same email asks again within a minute: "If an account uses this email, we have sent
  it a link to set a new password. The link works for 60 minutes." The answer shows on the same
  screen. A stranger cannot use the screen to learn which emails have accounts.
- **The answer also takes the same time** for every email. The link is made and the email is sent
  after the answer has gone back to the browser, so the wait for the mail server does not show. A
  failure while sending is written to the site's log; the person still sees the same answer.
- **The tool's screen says otherwise:** "We can't find a user with that email address" for an unknown
  email. That wording is David's and stays. The difference is listed in the pull request for him.
- **The email's link** leads to the course's "Set a new password" screen when the link was asked for
  on the course address, and to the tool's screen when it was asked for on the tool's address. The
  email's own wording is Laravel's, shared with the tool, and does not change now.
- **A new password saved:** the person is signed in, which enrolls them (`enrollment.md`), the session
  is renewed, and they are on My course with "Your password has been changed."
- **Refused:** a password shorter than 8 characters, two passwords that differ, or an empty or
  malformed email each get their message beside the box. Nothing changes and the password boxes are
  empty.
- **A link that has expired (after 60 minutes) or was already used,** or an email that does not match
  the link, gives one message: "This link has expired or was already used. Ask for a new one." with a
  link back to the first screen. The password is not changed and nobody is signed in.
- **An account made through Google** can ask for a link and set a password, as on the tool's screen
  today: the tool's screen sends a link to any email with an account
  (`app/Livewire/Auth/Passwords/Email.php` line 19) and sets the new password without looking at
  Google (`app/Livewire/Auth/Passwords/Reset.php` lines 38-46). David's own message for such accounts
  says "reset your password to set one" (AUTH-37, `lang/en/auth.php` line 11; on the course,
  SIGNIN-08). The course does the same and no more: the account keeps its link to Google, its name
  and its email, and can then sign in either way.

## Safety

Each screen takes at most 10 submissions a minute from one person. Laravel also sends at most one
link a minute to the same email.

## Real email

The tests catch the email before it leaves. They prove the right email would be sent with the right
link; they do not prove a real email arrives. A real send still needs, from Avigail and David:

- the sending mailbox, for example a do-not-reply address;
- the server's mail settings: the mailer set to SMTP, host, port, username, password, from-address and
  from-name;
- the domain's sender records, so other mail servers trust the email;
- one real send from the course address and one from the tool's, checking inbox against spam.

Since 2026-12-29 both sites send real email through the hosting's mail server, from
do-not-reply@howtolearngemara.org. Measured that day on the course site, before this change: asking
for an email with no account took 0.67 seconds, while an email with an account also waited for the
mail server, so the time told a stranger which emails have accounts.

The email is sent within the same request, after the answer has been sent to the browser. Both sites
run PHP-FPM, which lets the answer go out first. A queue is not used: the servers have no queue
worker, and an email sent from a queue would build its link from the site's main address setting
rather than the address of the request.

## Database

No database change. The reset tokens table already exists.

---

## Scenarios

```gherkin
Feature: Resetting a password on the course

  # US-W5
  Scenario: RESET-01 - The course has its own screen to ask for a link        (specified)
    Given I am not signed in on the course address
    When I follow "Forgot your password?" from the sign-in pop-up or the sign-in page
    Then I am on "/password/reset" on the course address
    And its heading is "Reset your password"
    And I see an email box and the button "Email me a link"
    And it has the course header and footer, and the shared course button

  # US-W5
  Scenario: RESET-02 - Asking gives the same answer for every email           (specified)
    # The test fakes mail. It does not prove a real email arrives.
    Given I am on the course's reset screen
    When I ask for a link for an email that has an account
    Then I see "If an account uses this email, we have sent it a link to set a new password. The link works for 60 minutes."
    And an email with a reset link is sent to that address
    When I ask for a link for an email with no account
    Then I see the same words
    And no email is sent
    When I ask again for the first email within a minute
    Then I see the same words

  # US-W5
  Scenario: RESET-03 - The email's link leads to the course screen            (specified)
    # The test fakes mail.
    Given I asked for a link on the course address
    Then the link in the email is on the course address
    When I open it
    Then I see "Set a new password" in the course look
    And my email is filled in

  # US-W5
  Scenario: RESET-04 - A new password signs me in and takes me to my course   (specified)
    Given I opened a valid link from the email
    When I enter a new password twice and press "Save new password"
    Then my password is changed
    And I am signed in and enrolled
    And my session was renewed
    And I am on my course page with "Your password has been changed."
    And I can sign in with the new password

  Scenario: RESET-05 - A refused new password changes nothing                 (specified)
    Given I opened a valid link from the email
    When I enter a password shorter than 8 characters, or two passwords that differ
    Then I am told what to fix beside the box
    And my password is not changed
    And I am not signed in
    And the password boxes are empty

  Scenario: RESET-06 - An expired or used link says so                        (specified)
    Given my link is more than 60 minutes old
    When I open it and save a new password
    Then I see "This link has expired or was already used. Ask for a new one."
    And a link back to the screen to ask for one
    And my password is not changed and I am not signed in
    Given I already used my link once
    When I use it again
    Then I see the same message
    When the email I enter does not match the link
    Then I see the same message

  Scenario: RESET-07 - The reset screens limit submissions                    (specified)
    When either reset screen is sent more than 10 times in one minute
    Then the submissions after the tenth are refused

  Scenario: RESET-08 - The tool's reset screens are unchanged                  (specified)
    When I open "/password/reset" on the tool's address
    Then I see the tool's reset screen as before
    And a link asked for there leads to the tool's address

  Scenario: RESET-10 - An account made through Google can set a password, as on the tool  (specified)
    # The test fakes mail.
    Given my account was made through Google
    When I ask for a link on the course's reset screen and save a new password from it
    Then I can sign in with that password
    And my account is still linked to Google, and Google still signs me in
    And my name and email are unchanged

  # US-W5
  Scenario: RESET-11 - Asking takes the same time for every email             (specified)
    # The test fakes mail. Timing on the real site is measured by hand and listed in the PR.
    Given I am on the course's reset screen
    When I ask for a link for an email that has an account
    Then the answer is ready before the link is made or the email is sent
    And the email with the link is sent after the answer
    When sending the email fails after the answer
    Then I still see the same answer
    And the failure is written to the site's log

  Scenario: RESET-09 - The reset screens are ready for a second language and fit a phone (specified)
    When the reset screen templates are read
    Then they hold no English words typed into them
    And they use no left or right spacing, border or alignment classes
    And their email and password boxes are left-to-right
    Given a phone-width screen
    When I open either reset screen
    Then the page does not scroll sideways and its button can be reached
```
