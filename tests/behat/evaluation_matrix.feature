@local @local_crea
Feature: Integral assessment matrix 80/20
  In order to keep the summative grade coherent with the objectives
  As the assigned instructional designer
  I adjust the contributions in the activities of origin and the matrix explains every difference

  # People, scopes, projects, objectives and activities are fictitious (D7, rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname          | email              |
      | laura    | Laura     | Méndez (ficticia) | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)   | carlos@example.com |
    And the following "local_crea > scopes" exist:
      | idnumber | name                              |
      | FICT-PSI | Facultad de Psicología (ficticia) |
    And the following "local_crea > enablements" exist:
      | user   | scope    | func   |
      | laura  | FICT-PSI | di     |
      | carlos | FICT-PSI | expert |
    And the following "local_crea > projects" exist:
      | scope    | code    | title                                 | status      |
      | FICT-PSI | VIR-024 | Psicología del aprendizaje (ficticio) | development |
    And the following "local_crea > assignments" exist:
      | user   | project | func   |
      | laura  | VIR-024 | di     |
      | carlos | VIR-024 | expert |
    And the following "local_crea > modules" exist:
      | project | title                                 | typology   | hours |
      | VIR-024 | Fundamentos del aprendizaje           | foundation | 48    |
      | VIR-024 | Aplicación de teorías del aprendizaje | immersive  | 48    |
    And the following "local_crea > transversals" exist:
      | project | statement                                          |
      | VIR-024 | Comunicar ideas con claridad y ética (ficticio).   |
    And the following "local_crea > activities" exist:
      | module                                | moment      | modkind | title                         | hours | evaluative | weight | ot1 |
      | Fundamentos del aprendizaje           | share       | forum   | Socialización (ficticia)      | 8     | formative  |        |     |
      | Fundamentos del aprendizaje           | demonstrate | assign  | Evidencia uno (ficticia)      | 16    | summative  | 40     | 10  |
      | Aplicación de teorías del aprendizaje | demonstrate | assign  | Evidencia dos (ficticia)      | 16    | summative  | 30     | 10  |

  @pa_c03_004
  Scenario: The matrix reads every activity of origin and explains the differences (PA-C03-004B)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    When I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Assessment system" "link" in the ".local-crea-tnav" "css_element"
    Then I should see "Matrix of contributions by activity"
    And I should see "EO 2" in the ".local-crea-matrix" "css_element"
    And I should see "TO 1" in the ".local-crea-matrix" "css_element"
    And I should see "Module 1 · Share · Formative" in the ".local-crea-matrix" "css_element"
    And I should see "Essential 70.00 / 80 %"
    And I should see "Transversal 20.00 / 20 %"
    And I should see "Distribution pending"
    And I should see "Essential objectives: they sum 70.00; 10.00 points missing to reach 80."
    And I should see "Course total: 90.00 of 100."
    And the "Validate disciplinary" "button" should be disabled
    And I should see "The assessment system is incomplete. It belongs to Carlos Ruiz (ficticio) · Expert."
    And "Contributions" "button" should exist in the "//tr[contains(., 'Evidencia dos (ficticia)')]" "xpath_element"
    And I click on "Activity" "link" in the "//tr[contains(., 'Evidencia dos (ficticia)')]" "xpath_element"
    And I should see "You are in the activity of origin."

  @javascript @pa_c03_004
  Scenario: The ID adjusts the contributions in the origin until 80 + 20 (PA-C03-004A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Assessment system" "link" in the ".local-crea-tnav" "css_element"
    When I click on "Contributions" "button" in the "//tr[contains(., 'Evidencia dos (ficticia)')]" "xpath_element"
    And I set the field "EO 2" to "-5"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    Then I should see "Contributions cannot be negative." in the ".modal-dialog" "css_element"
    And I set the field "EO 2" to "40"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    And I should see "Consistent matrix"
    And I should see "Essential 80.00 / 80 %"
    And I should not see "The matrix is not consistent."
    And I should see "Record of the component"

  @pa_c03_004
  Scenario: The expert consults the matrix without contributions to edit (PA-C03-004B)
    Given I log in as "carlos"
    And I am on the "VIR-024" "local_crea > project" page
    When I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Assessment system" "link" in the ".local-crea-tnav" "css_element"
    Then I should see "Evidencia uno (ficticia)" in the ".local-crea-matrix" "css_element"
    And "Contributions" "button" should not exist in the "region-main" "region"
    And the "Validate disciplinary" "button" should be disabled
