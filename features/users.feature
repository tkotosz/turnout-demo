Feature: Users
  In order to know who uses the API
  As a person using it
  I want to look a user up, list the users, and compare two

  Rules:
    - A user is found by their name. A name nobody has is not found.
    - The users are listed by name, 20 to a page. Each listing is noted in the audit.
    - Two users compared say whether their email addresses share a domain. A name nobody has is
      not compared: it is not found.

  Background:
    Given these users have accounts:
      | name  | email             |
      | ada   | ada@example.com   |
      | alan  | alan@example.org  |
      | grace | grace@example.com |

  Scenario: A user found by their name
    When someone looks up ada
    Then they find ada with the email "ada@example.com"

  Scenario: A name nobody has
    When someone looks up bob
    Then nobody is found by the name "bob"

  Scenario: The users listed by name
    When someone lists the users
    Then they see page 1 of 1: ada, alan, grace
    And the audit notes "3 users listed, page 1 of 1"

  Scenario: The users listed 20 to a page
    Given 20 more users have accounts
    When someone lists page 2 of the users
    Then they see page 2 of 2, with 3 users on it

  Scenario: Two users whose email addresses share a domain
    When someone compares ada and grace
    Then ada and grace share an email domain

  Scenario: Two users whose email addresses don't
    When someone compares ada and alan
    Then ada and alan don't share an email domain

  Scenario: A name nobody has is not compared
    When someone compares bob and ada
    Then nobody is found by the name "bob"
