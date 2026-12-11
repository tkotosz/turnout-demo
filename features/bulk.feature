Feature: Bulk changes
  In order to change many users at once
  As someone looking after the users
  I want to import users from a list, and delete the users whose names start alike

  Rules:
    - An import checks every row first: a name of at least 2 characters, and an email address
      with an @ in it. Every problem is told at once, by row, and then nothing is kept.
    - The rows are then kept in their order. An email address already taken stops the import
      there: the rows before it are kept, the rest are not.
    - Deleting the users whose names start alike asks first, naming exactly the users found; only
      a yes deletes them. A start no name has deletes nothing, and asks nothing.

  Background:
    Given these users have accounts:
      | name | email            |
      | ada  | ada@example.com  |
      | alan | alan@example.org |

  Scenario: Users imported
    When these users are imported:
      | name  | email             |
      | grace | grace@example.com |
      | linus | linus@example.com |
    Then grace has an account with the email "grace@example.com"
    And linus has an account with the email "linus@example.com"

  Scenario: Every problem of an import is told at once, and nothing is kept
    When these users are imported:
      | name  | email             |
      | x     |                   |
      | grace | grace@example.com |
      | linus | nope              |
    Then the import is refused with these problems:
      | row | field | problem                     |
      | 1   | name  | at least 2 characters       |
      | 3   | email | an email address, with an @ |
    And grace has no account

  Scenario: An email address already taken stops the import there
    When these users are imported:
      | name  | email             |
      | grace | grace@example.com |
      | ada2  | ada@example.com   |
      | linus | linus@example.com |
    Then the import is stopped: "ada@example.com" is taken
    And grace has an account with the email "grace@example.com"
    And linus has no account

  Scenario: The users whose names start alike are deleted, once confirmed
    When the users whose names start with "a" are deleted, and the deletion is confirmed
    Then deleting ada, alan was asked to be confirmed
    And ada has no account
    And alan has no account

  Scenario: Not confirmed, nothing is deleted
    When the users whose names start with "a" are deleted, and the deletion is not confirmed
    Then the deletion of ada, alan is not confirmed
    And ada has an account with the email "ada@example.com"

  Scenario: A start no name has deletes nothing
    When the users whose names start with "z" are deleted, and the deletion is confirmed
    Then no name starts with "z"
    And nothing was asked
