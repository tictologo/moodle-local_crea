@local @local_crea
Feature: Ficha of a project with its scope selector and six tabs
  In order to design in the place of origin without duplicates
  As the assigned instructional designer
  I move between the integral view and each module keeping the identity of the project

  # People, scopes and projects are fictitious (D7, rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname          | email              |
      | laura    | Laura     | Méndez (ficticia) | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)   | carlos@example.com |
      | elena    | Elena     | Ríos (ficticia)   | elena@example.com  |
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
      | VIR-024 | Diseño de una intervención educativa  | active     | 48    |

  @pa_c03_001
  Scenario: Open a module, go to an activity moment and come back to the integral view (PA-C03-001A)
    Given I log in as "laura"
    When I am on the "VIR-024" "local_crea > project" page
    Then I should see "Psicología del aprendizaje (ficticio)"
    And I should see "Summary of the project"
    And I should see "Integral view"
    And I should see "Fundamentos del aprendizaje"
    And I should see "Syllabus" in the ".local-crea-ptabs2" "css_element"
    And I should see "Quality" in the ".local-crea-ptabs2" "css_element"
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I should see "Module 1 · Foundation"
    And I should not see "Summary of the project"
    And I click on "Demonstrate" "link" in the ".local-crea-mnav" "css_element"
    And I should see "No specifications in this moment"
    And I should see "You have not specified this moment yet. CREA preloads no sample content."
    And I should see "Psicología del aprendizaje (ficticio)"
    And I click on "Integral view" "link" in the ".local-crea-mcards" "css_element"
    And I should see "Summary of the project"
    And I should see "Psicología del aprendizaje (ficticio)"
    And I should see "0 / 3"
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I should see "Learning moment"
    And I should see "Demonstrate" in the "#local-crea-panel h3" "css_element"

  @pa_c03_001
  Scenario: The illustrative bar is not a global progress (PA-C03-001B)
    Given I log in as "carlos"
    When I am on the "VIR-024" "local_crea > project" page
    Then I should see "Institutional consultation"
    And I should see "0%" in the ".local-crea-mcards" "css_element"
    And I should not see "%" in the ".local-crea-mchoice[aria-current]" "css_element"
    And I should see "it is not a global progress of the project nor a measure of effort"
    And I should see "That is why «Integral view» shows no percentage"

  Scenario: Knowing the link gives no ficha (RN-008)
    Given I log in as "elena"
    When I am on the "VIR-024" "local_crea > project" page
    Then I should not see "Psicología del aprendizaje (ficticio)"
    And I should not see "Integral view"
    And I should see "Knowing the link gives no access"
