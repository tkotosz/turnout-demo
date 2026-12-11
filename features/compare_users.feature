Feature: Compare two users
  In order to know who uses the API
  As a person using it
  I want to compare two users

  Rules:
    - Two users compared say whether their email addresses share a domain. A name nobody has is
      not compared: it is not found.

  Background:
    Given these users have accounts:
      | name  | email             |
      | ada   | ada@example.com   |
      | alan  | alan@example.org  |
      | grace | grace@example.com |

  Scenario: Two users whose email addresses share a domain
    When someone compares ada and grace
    Then ada and grace share an email domain

  Scenario: Two users whose email addresses don't
    When someone compares ada and alan
    Then ada and alan don't share an email domain

  Scenario: A name nobody has is not compared
    When someone compares bob and ada
    Then nobody is found by the name "bob"
