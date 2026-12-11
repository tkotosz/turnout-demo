Feature: Get a user
  In order to know who uses the API
  As a person using it
  I want to look a user up by their name

  Rules:
    - A user is found by their name. A name nobody has is not found.

  Background:
    Given these users have accounts:
      | name | email            |
      | ada  | ada@example.com  |
      | alan | alan@example.org |

  Scenario: A user found by their name
    When someone looks up ada
    Then they find ada with the email "ada@example.com"

  Scenario: A name nobody has
    When someone looks up bob
    Then nobody is found by the name "bob"
