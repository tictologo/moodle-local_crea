@local @local_crea
Feature: Observations, returns and local blocks of the design
  In order to adjust the design without stopping the rest of the project
  As the expert, the designated supervisor and the instructional designer
  We register observations on one object and version, attend them with evidence and verify them

  # People, scopes, projects, activities and observations are fictitious (D7, rule 6 of CLAUDE.md).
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
      | lesson                       | title                |
      | ¿Cómo aprendemos? (ficticia) | Conceptos (ficticia) |

  @pa_c03_008
  Scenario: A block stays local to its module and a recommendation does not block (PA-C03-008A)
    Given the following "local_crea > observations" exist:
      | module                                | author | category | severity       | statement                              |
      | Fundamentos del aprendizaje           | carlos | disc     | blocking       | Falta un ejemplo disciplinar (ficticio). |
      | Aplicación de teorías del aprendizaje | andres | com      | recommendation | Unificar el tono (ficticio).           |
    And I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    When I click on "Quality" "link" in the ".local-crea-ptabs2" "css_element"
    Then I should see "2 observations registered."
    And I should see "Falta un ejemplo disciplinar (ficticio)."
    And I should see "OBS-024-001"
    And I should see "Unificar el tono (ficticio)."
    And I should see "Recommendation"
    And I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    And I should see "Local block"
    And I should see "OBS-024-001: open blocking observation; the ID attends it with evidence."
    And I should see "Register attention"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Aplicación de teorías del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    And I should not see "Local block"
    And I should see "Unificar el tono (ficticio)."

  @pa_c03_008
  Scenario: The ID does not verify and nobody registers what is not of their function (PA-C03-008B)
    Given the following "local_crea > observations" exist:
      | module                      | author | category | status   | statement                         |
      | Fundamentos del aprendizaje | andres | ped      | attended | Ajustar la intención (ficticio). |
    When I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Quality" "link" in the ".local-crea-ptabs2" "css_element"
    Then I should see "Ajustar la intención (ficticio)."
    And "Verify adjustment" "button" should not exist
    And "Register attention" "button" should not exist
    And I log out
    And I log in as "carlos"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Quality" "link" in the ".local-crea-ptabs2" "css_element"
    And "Verify adjustment" "button" should not exist
    And I log out
    And I log in as "andres"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Quality" "link" in the ".local-crea-ptabs2" "css_element"
    And "Verify adjustment" "button" should exist

  @javascript @pa_c03_008 @pa_c03_007
  Scenario: The supervisor returns with a blocking observation and the ID attends it (PA-C03-008A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    And I click on "Present proposal" "button"
    And I set the field "I confirm this is the version that is validated. Decisions will be given on its fixed copy." to "1"
    And I click on "Present version" "button" in the ".modal-footer" "css_element"
    And I should see "Fixed copy v1"
    And I log out
    And I log in as "andres"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Validations" "link" in the ".local-crea-mnav" "css_element"
    When I click on "Decide" "button"
    And I click on "Return with observations" "radio" in the ".modal-dialog" "css_element"
    And I set the field "Finding and expected adjustment" in the ".modal-dialog" "css_element" to "Precisar la intención de la evidencia (ficticio)."
    And I click on "Record decision" "button" in the ".modal-footer" "css_element"
    Then I should see "Precisar la intención de la evidencia (ficticio)."
    And I should see "Local block"
    And I log out
    And I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I should see "Design returned with observations"
    And I click on "Quality" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Register attention" "button"
    And I set the field "Evidence of the adjustment" in the ".modal-dialog" "css_element" to "Intención precisada (ficticio)."
    And I click on "Register attention" "button" in the ".modal-footer" "css_element"
    And I should see "Attended"
