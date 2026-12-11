Feature: List the users
  In order to know who uses the API
  As a person using it
  I want to list the users

  Rules:
    - The users are listed by name, 20 to a page. Each listing is noted in the audit.

  Background:
    Given these users have accounts:
      | name  | email             |
      | grace | grace@example.com |
      | ada   | ada@example.com   |
      | alan  | alan@example.org  |

  Scenario: The users listed by name
    When someone lists the users
    Then they see page 1 of 1: ada, alan, grace
    And the audit notes "3 users listed, page 1 of 1"

  Scenario: The users listed 20 to a page
    Given 20 more users have accounts
    When someone lists page 2 of the users
    Then they see page 2 of 2, with 3 users on it
