@local @local_crea
Feature: Present the design of a module and validate it by version
  In order to authorise the design and its needs on the right version
  As the instructional designer, the expert and the designated supervisor
  We present a fixed copy and give each conformity on it, with our own function

  # People, scopes, projects, activities and resources are fictitious (D7, rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname          | email              |
      | laura    | Laura     | Méndez (ficticia) | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)   | carlos@example.com |
      | andres   | Andrés    | Vega (ficticio)   | andres@example.com |
    And the following "local_crea > scopes" exist:
      | idnumber | name                              |
      | FICT-PSI | Facultad de Psicología (ficticia) |
    And the following "local_crea > enablements" exist:
      | user   | scope    | func       |
      | laura  | FICT-PSI | di         |
      | carlos | FICT-PSI | expert     |
      | andres | FICT-PSI | supervisor |
    And the following "local_crea > projects" exist:
      | scope    | code    | title                                 | status      |
      | FICT-PSI | VIR-024 | Psicología del aprendizaje (ficticio) | development |
    And the following "local_crea > assignments" exist:
      | user   | project | func       |
      | laura  | VIR-024 | di         |
      | carlos | VIR-024 | expert     |
      | andres | VIR-024 | supervisor |
    And the following "local_crea > modules" exist:
      | project | title                                 | typology   | hours |
      | VIR-024 | Fundamentos del aprendizaje           | foundation | 48    |
      | VIR-024 | Aplicación de teorías del aprendizaje | immersive  | 48    |
    And the following "local_crea > activities" exist:
      | module                      | moment      | modkind | title                         | hours | orientation                | evaluative |
      | Fundamentos del aprendizaje | explore     | lesson  | ¿Cómo aprendemos? (ficticia)  | 16    | Acompaña (ficticia).       | none       |
      | Fundamentos del aprendizaje | share       | forum   | Foro de contraste (ficticio)  | 16    | Modera (ficticio).         | formative  |
      | Fundamentos del aprendizaje | demonstrate | assign  | Evidencia integradora (fict.) | 16    | Conserva la rúbrica (fic). | summative  |
    And the following "local_crea > pages" exist:
      | lesson                       | title                  |
      | ¿Cómo aprendemos? (ficticia) | Conceptos (ficticia)   |

  @pa_c03_007
  Scenario: Nobody validates a module without a presented copy (PA-C03-007B)
    Given I log in as "carlos"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    When I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    Then I should see "Validations and observations"
    And I should see "In design"
    And I should see "There is no fixed copy presented for this module yet."
    And the "Decide" "button" should be disabled
    And I should see "Module 1 has no presented proposal. The ID presents it with its fixed copy."
    And "Present proposal" "button" should not exist
    And I click on "Check consistency" "link"
    And I should see "Consistency of version 1"
    And I should see "Dedication of the route: 48 of 48 h"
    And I should see "Each lesson has pages"
    And I should see "No new production needs in this version."
    And I click on "Validation decisions" "link"
    And I should see "No decisions recorded."

  @pa_c03_007
  Scenario: The ID sees what is missing before presenting an incomplete module (PA-C03-007B)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Aplicación de teorías del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    When I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    Then the "Present proposal" "button" should be enabled
    And "Decide" "button" should not exist
    And I click on "Check consistency" "link"
    And I should see "Missing: Explore, Share, Demonstrate."
    And I should see "There are no lessons."

  @javascript @pa_c03_007 @pa_c03_005
  Scenario: The ID presents, the expert and the supervisor give their conformities and the version is approved (PA-C03-007A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    When I click on "Present proposal" "button"
    And I click on "Present version" "button" in the ".modal-footer" "css_element"
    Then I should see "Confirm that this is the version that is validated." in the ".modal-dialog" "css_element"
    And I set the field "I confirm this is the version that is validated. Decisions will be given on its fixed copy." to "1"
    And I click on "Present version" "button" in the ".modal-footer" "css_element"
    # The confirmation toast does not survive the reload of the page: the review shows the fixed copy.
    And I should see "Fixed copy v1"
    And I should see "In review"
    And I log out
    And I log in as "carlos"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    And I click on "Decide" "button"
    And I set the field "Note (optional)" to "Abordaje suficiente (ficticio)."
    And I click on "Record decision" "button" in the ".modal-footer" "css_element"
    And I should see "Conforming" in the ".local-crea-conf2" "css_element"
    And I log out
    And I log in as "andres"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    And I click on "Decide" "button"
    And I click on "Record decision" "button" in the ".modal-footer" "css_element"
    And I should see "Approved"
    And I click on "Validation decisions" "link"
    And I should see "CREA · rule RF-C03-007" in the ".modal-dialog" "css_element"
    And I should see "Abordaje suficiente (ficticio)." in the ".modal-dialog" "css_element"
