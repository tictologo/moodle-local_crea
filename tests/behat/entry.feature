@local @local_crea
Feature: Enter CREA
  In order to manage the virtualisation of courses
  As an authenticated user
  I need to reach CREA and see only what my enablement allows

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                  |
      | dina     | Dina      | Ficticia | dina@example.com       |

  Scenario: A user without enablement sees no data
    Given I log in as "dina"
    When I visit "/local/crea/index.php"
    Then I should see "CREA - Virtualisation management"
    And I should see "You do not have access to this content"
    And I should see "Your account is not enabled in any CREA scope"
    # Every entry answers the same (Antigravity S7, hallazgo 4).
    And I visit "/local/crea/commitments.php"
    And I should see "You do not have access to this content"
    And I should not see "Commitments" in the "region-main" "region"
