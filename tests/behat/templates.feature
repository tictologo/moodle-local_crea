@local @local_crea
Feature: Institutional template versions
  In order to control structures without a free editor
  As a leader of a scope
  I publish versions prepared by development and withdraw them from new adoptions

  # The family, people and scopes are fictitious (D7, rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname           | email             |
      | marta    | Marta     | Salazar (ficticia) | marta@example.com |
      | laura    | Laura     | Méndez (ficticia)  | laura@example.com |
    And the following "local_crea > scopes" exist:
      | idnumber | name                             |
      | FICT-EDU | Formación transversal (ficticia) |
    And the following "local_crea > enablements" exist:
      | user  | scope    | func   |
      | marta | FICT-EDU | leader |
      | laura | FICT-EDU | di     |
    And the following "local_crea > templates" exist:
      | family    | familyname                    | version | package     | status    | publishref                    |
      | FICT-BASE | Curso modular CREA (ficticia) | 1       | CREA-base-1 | withdrawn | Acta 17 de 2026 (ficticia)    |
      | FICT-BASE | Curso modular CREA (ficticia) | 2       | CREA-base-2 | published | Acta 22 de 2026 (ficticia)    |
      | FICT-BASE | Curso modular CREA (ficticia) | 3       | CREA-base-3 | prepared  |                               |

  @pa_c02_004
  Scenario: The leader reads the versions of the family and their availability (PA-C02-004A)
    Given I log in as "marta"
    When I visit "/local/crea/index.php"
    And I follow "Templates"
    Then I should see "Institutional template versions"
    And I should see "Institutional family: Curso modular CREA (ficticia)"
    And I should see "Prepared by development" in the "CREA-base-3" "table_row"
    And I should see "Review and publish" in the "CREA-base-3" "table_row"
    And I should see "Published" in the "CREA-base-2" "table_row"
    And I should see "Acta 22 de 2026 (ficticia)" in the "CREA-base-2" "table_row"
    And I should see "Withdrawn from new adoptions" in the "CREA-base-1" "table_row"
    And I should not see "Review and publish" in the "CREA-base-2" "table_row"
    And I should see "Publishing or withdrawing changes no project"

  @pa_c02_004 @javascript
  Scenario: The leader publishes a prepared version with the reference of the act (PA-C02-004A)
    Given I log in as "marta"
    And I visit "/local/crea/templates.php"
    When I click on "Review and publish" "button" in the "CREA-base-3" "table_row"
    And I click on "Publish" "button" in the ".modal-dialog" "css_element"
    Then I should see "Enter the reference of the institutional act." in the ".modal-dialog" "css_element"
    And I set the field "Reference of the institutional act" to "Acta 24 de 2026 (ficticia)"
    And I set the field "I reviewed the package and its identification." to "1"
    And I click on "Publish" "button" in the ".modal-dialog" "css_element"
    And I should see "Published" in the "CREA-base-3" "table_row"
    And I should see "Acta 24 de 2026 (ficticia)" in the "CREA-base-3" "table_row"
    And I should see "Version 3 published for new adoptions. Reference: Acta 24 de 2026 (ficticia)."

  @pa_c02_004 @javascript
  Scenario: The leader withdraws a version from new adoptions with a reason (PA-C02-004A)
    Given I log in as "marta"
    And I visit "/local/crea/templates.php"
    When I click on "Withdraw from new adoptions" "button" in the "CREA-base-2" "table_row"
    Then I should see "It is the only published version of the family." in the ".modal-dialog" "css_element"
    And I set the field "Reason" to "Sustituida por la versión 3 (ficticio)."
    And I click on "Withdraw" "button" in the ".modal-dialog" "css_element"
    And I should see "Withdrawn from new adoptions" in the "CREA-base-2" "table_row"
    And I should see "Reason: Sustituida por la versión 3 (ficticio)." in the "CREA-base-2" "table_row"

  @pa_c02_004
  Scenario: A DI cannot publish or change templates (PA-C02-004B)
    Given I log in as "laura"
    When I visit "/local/crea/templates.php"
    Then I should see "Publishing and withdrawing template versions belongs to the leader of the scope"
    And I should not see "Review and publish"
    And I should not see "Templates" in the ".local-crea-pnav" "css_element"
