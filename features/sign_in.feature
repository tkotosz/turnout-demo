Feature: Sign in
  In order to use the users API as myself
  As someone with an account
  I want to sign in with my name and password

  Rules:
    - Signing in takes the name and the password. When either is wrong, it does not say which.

  Background:
    Given ada has an account with the email "ada@example.com" and the password "analytical engine"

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
