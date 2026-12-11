Feature: Delete an account
  In order to leave
  As someone signed in
  I want to delete my account

  Rules:
    - A user may delete their own account, nobody else's.

  Background:
    Given ada has an account with the email "ada@example.com" and the password "analytical engine"
    And alan has an account with the email "alan@example.org" and the password "turing machine"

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
