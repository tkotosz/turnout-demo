Feature: Accounts
  In order to use the users API as myself
  As a person
  I want to sign up, sign in and out, and delete my account

  Rules:
    - A sign-up needs a name of at least 2 characters, an email address with an @, a password of
      at least 8 characters typed the same twice, and the terms accepted. Every problem is told at
      once, by field.
    - An email address belongs to one account only.
    - Signing in takes the name and the password. When either is wrong, it does not say which.
    - A user may delete their own account, nobody else's.

  Background:
    Given ada has an account with the email "ada@example.com" and the password "analytical engine"
    And alan has an account with the email "alan@example.org" and the password "turing machine"

  @cli
  Scenario: A new user signs up
    When grace signs up with the email "grace@example.com" and the password "correct horse"
    Then grace has an account with the email "grace@example.com"
    And grace can sign in with the password "correct horse"

  @cli
  Scenario: An email address already taken is refused
    When grace signs up with the email "ada@example.com" and the password "correct horse"
    Then the sign-up is refused: "ada@example.com" is taken
    And grace has no account

  @cli
  Scenario: Every problem of a sign-up is told at once
    When g signs up with the email "nope" and the password "short" without accepting the terms
    Then the sign-up is refused with these problems:
      | field    | problem                     |
      | name     | at least 2 characters       |
      | email    | an email address, with an @ |
      | password | at least 8 characters       |
      | terms    | accepted                    |
    And g has no account

  Scenario: The password is typed the same twice
    When grace signs up with the email "grace@example.com", the password "correct horse" and the confirmation "correct horses"
    Then the sign-up is refused with these problems:
      | field           | problem                        |
      | confirmPassword | the same password, typed again |
    And grace has no account

  Scenario: A user signs in with their name and password
    When ada signs in with the password "analytical engine"
    Then ada is signed in

  Scenario Outline: A wrong name or password is refused, without saying which
    When <name> signs in with the password "<password>"
    Then the sign-in is refused

    Examples:
      | name | password          |
      | ada  | difference engine |
      | bob  | analytical engine |

  Scenario: A user deletes their own account
    Given ada has signed in
    When ada deletes the account of ada
    Then ada has no account
    And ada can no longer sign in with the password "analytical engine"

  Scenario: Someone else's account is not theirs to delete
    Given ada has signed in
    When ada deletes the account of alan
    Then the deletion is refused: the account of alan is not ada's
    And alan has an account with the email "alan@example.org"

  @http-only
  Scenario: A user signs out
    Given ada has signed in
    When ada signs out
    Then ada is not signed in
