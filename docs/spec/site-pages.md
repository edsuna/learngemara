# Privacy, contact and accessibility pages

These pages live on the course address, are open to everyone without an account, and are linked from
the footer of every course page. Their wording lives in `lang/en/course.php` so it can be edited
without touching a template.

## Why the pages say what they say

The site collects personal details, possibly from people under 18, from students in Israel and the
United States. It does not ask anyone's age (meeting 2026-12-15). The wording follows Israel's Protection of Privacy Law, section 11 as
amended by Amendment 13, and the American rules that apply to a site like this: California's online
privacy law, including its removal right for people under 18, and the children's privacy rule for
anyone under 13.

Israeli law requires a notice beside each place data is collected, not only a link in a corner. So
the register page carries a short notice as well as a link to the full policy.

On 2026-12-22 Avigail shortened the course pages: the enroll page carries one line, "We do not sell
your data or share it for advertising. Read our Privacy Policy.", and the course sign-in page carries
none (PRIVACY-09 is retired). Whether one line meets the notice the law asks for is a question for David
and the lawyer, recorded in the pull request.
On 2026-12-23 stage of life, the goal and the pledge moved to the first lesson (`enrollment.md`), so
the policy says they are asked there, and that the pledge is needed to finish the first lesson rather
than to enroll.
The tool shares the register page, so the tool gets the notice too. Its link always leads to the
privacy page on the course address, which also covers the tool's data.

The pages promise only what the site does. In particular, the accessibility page does not claim full
compliance, because no formal audit has been done and the sign-in pages have not been reviewed.

These scenarios check that the required content is present. They do not establish that the wording
is legally sufficient. That needs a lawyer.

---

## Scenarios

```gherkin
Feature: Privacy

  Scenario: PRIVACY-01 - The privacy policy can be read without an account    (specified)
    Given I am not signed in
    When I open "/privacy" on the course address
    Then I see the privacy policy
    And it shows its effective date

  Scenario: PRIVACY-02 - The policy says who runs the site and what is collected (specified)
    When I open the privacy policy
    Then it names who runs the site and how to reach them
    And it lists each kind of data collected and why
    And it says that stage of life, the goal and the pledge are asked in the first lesson
    And it says which data is required, which is optional, and what happens without it
    And it says the pledge is needed to finish the first lesson, not to enroll

  Scenario: PRIVACY-03 - The policy says who receives the data                (specified)
    When I open the privacy policy
    Then it names who receives data and why: the hosting provider, Google, YouTube
    And it says data is not sold
    And it says whether third parties track activity on the site
    And it says how Do Not Track signals are treated

  Scenario: PRIVACY-04 - The policy explains my rights                        (specified)
    When I open the privacy policy
    Then it explains how to see my data, and how to ask to correct or delete it
    And it explains that people under 18 can ask to remove what they posted, and that removal may be incomplete
    And it says nothing about parent approval, since no age is asked
    And it does not promise rights the site cannot deliver

  Scenario: PRIVACY-05 - The policy addresses age, retention and changes      (specified)
    When I open the privacy policy
    Then it says the site is not for children under 13
    And it makes no promise to delete data on learning a user's age
    And it says how long data is kept
    And it says how changes to the policy are announced

  Scenario: PRIVACY-06 - The footer links to the privacy policy               (specified)
    When I open any course page
    Then the footer has a link with the word "Privacy" that leads to the policy

  Scenario: PRIVACY-07 - The enroll page and pop-up carry one line about data (specified)
    When I open the enroll page, or the Enroll pop-up
    Then under the form one line says we do not sell my data or share it for advertising
    And it links to the privacy policy
    And the sign-in pop-up carries no such line

  Scenario: PRIVACY-08 - The register page carries a notice                   (specified)
    When I open the register page, from the course or from the tool
    Then I see a short notice with the same points
    And its link leads to the privacy policy on the course address

Feature: Contact

  Scenario: CONTACT-01 - The contact page says how to reach us                (specified)
    Given a contact address is configured
    When I open "/contact" on the course address, signed in or not
    Then I see who to contact and the address as an email link
    And it says I can write about the course, the tool, my privacy or accessibility

  Scenario: CONTACT-02 - No contact address does not break the page           (specified)
    Given no contact address is configured
    When I open the contact page
    Then the page still loads
    And there is no empty email link

  Scenario: CONTACT-03 - The footer links to the contact page                 (specified)
    When I open any course page
    Then the footer has a Contact link that leads to the contact page

Feature: Accessibility

  Scenario: ACCESS-01 - The accessibility statement is honest and has a contact (specified)
    When I open "/accessibility" on the course address, signed in or not
    Then I see the measures taken on the course pages
    And I see what has not been reviewed
    And I see who to contact about a problem
    And I see when it was last updated
    And it does not claim full compliance

  Scenario: ACCESS-02 - The footer links to the accessibility statement       (specified)
    When I open any course page
    Then the footer has an Accessibility link that leads to the statement

  Scenario: ACCESS-03 - The measures the statement claims are true            (specified)
    When I open a course page
    Then there is one main heading and the headings are in order
    And images have text alternatives
    And links, buttons and questions can be reached with the keyboard
    And the main text and button colors meet the contrast the statement claims
    And so does text on every colored box and panel, and in the footer

  Scenario: ACCESS-04 - These pages fit a phone                               (specified)
    Given a phone-width screen
    When I open the privacy, contact or accessibility page
    Then the page does not scroll sideways
```
