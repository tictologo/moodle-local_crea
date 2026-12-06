@local @local_crea
Feature: Enter CREA
  In order to manage the virtualisation of courses
  As an authenticated user
  I need to reach the CREA entry page only with the access capability

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                  |
      | dina     | Dina      | Ficticia | dina@example.com       |

  Scenario: An authenticated user enters CREA
    Given I log in as "dina"
    When I visit "/local/crea/index.php"
    Then I should see "CREA - Virtualisation management"
    And I should see "This is an early development version"

  Scenario: A user without the access capability is rejected
    Given the following "permission overrides" exist:
      | capability      | permission | role | contextlevel | reference |
      | local/crea:view | Prohibit   | user | System       |           |
    And I log in as "dina"
    When I visit "/local/crea/index.php"
    Then I should not see "This is an early development version"
