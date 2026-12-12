Feature: Sign up
  In order to use the users API as myself
  As a person
  I want to sign up for an account

  Rules:
    - A sign-up needs a name of at least 2 characters, an email address with an @, a password of
      at least 8 characters typed the same twice, and the terms accepted. Every problem is told at
      once, by field.
    - A name belongs to one account only, and so does an email address: signing up under a name
      taken does not touch that account.

  Background:
    Given ada has an account with the email "ada@example.com" and the password "analytical engine"

  Scenario: A new user signs up
    When grace signs up with the email "grace@example.com" and the password "correct horse"
    Then grace has an account with the email "grace@example.com"
    And grace can sign in with the password "correct horse"

  Scenario: An email address already taken is refused
    When grace signs up with the email "ada@example.com" and the password "correct horse"
    Then the sign-up is refused: "ada@example.com" is taken
    And grace has no account

  Scenario: A name already taken is refused, its account untouched
    When ada signs up with the email "ada@other.org" and the password "correct horse"
    Then the sign-up is refused: the name "ada" is taken
    And ada has an account with the email "ada@example.com"
    And ada can sign in with the password "analytical engine"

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
