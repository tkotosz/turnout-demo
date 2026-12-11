Feature: Delete the users whose names start alike
  In order to clear out many users at once
  As someone looking after the users
  I want to delete the users whose names start alike

  Rules:
    - Deleting the users whose names start alike asks first, naming exactly the users found; only
      a yes deletes them. A start no name has deletes nothing, and asks nothing.

  Background:
    Given these users have accounts:
      | name  | email             |
      | ada   | ada@example.com   |
      | alan  | alan@example.org  |
      | grace | grace@example.com |

  Scenario: The users whose names start alike are deleted, once confirmed
    When the users whose names start with "a" are deleted, and the deletion is confirmed
    Then deleting ada, alan was asked to be confirmed
    And ada has no account
    And alan has no account
    And grace has an account with the email "grace@example.com"

  Scenario: Not confirmed, nothing is deleted
    When the users whose names start with "a" are deleted, and the deletion is not confirmed
    Then the deletion of ada, alan is not confirmed
    And ada has an account with the email "ada@example.com"

  Scenario: A start no name has deletes nothing
    When the users whose names start with "z" are deleted, and the deletion is confirmed
    Then no name starts with "z"
    And nothing was asked
