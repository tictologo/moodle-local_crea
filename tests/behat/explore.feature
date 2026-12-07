@local @local_crea
Feature: Explora of a module with lessons and pages
  In order to structure the learning and edit the content clearly
  As the assigned instructional designer
  I organise lessons and pages and edit each page directly

  # People, scopes, projects, lessons and pages are fictitious (D7, rule 6 of CLAUDE.md).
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
    And the following "local_crea > lessons" exist:
      | module                      | title                          | hours | orientation                       |
      | Fundamentos del aprendizaje | ¿Qué es aprender? (ficticia)   | 6     | Abre con una pregunta (ficticia). |
      | Fundamentos del aprendizaje | ¿Cómo aprendemos? (ficticia)   | 6     | Retoma ejemplos (ficticia).       |
    And the following "local_crea > pages" exist:
      | lesson                       | title                  | intention               |
      | ¿Qué es aprender? (ficticia) | Página A1 (ficticia)   | Introducir el concepto. |
      | ¿Qué es aprender? (ficticia) | Página A2 (ficticia)   | Contrastar definiciones |
      | ¿Qué es aprender? (ficticia) | Página A3 (ficticia)   | Ejemplificar            |
      | ¿Qué es aprender? (ficticia) | Página A4 (ficticia)   | Cerrar                  |
      | ¿Cómo aprendemos? (ficticia) | Página B1 (ficticia)   | Introducir teorías      |
      | ¿Cómo aprendemos? (ficticia) | Página B2 (ficticia)   | Comparar                |
      | ¿Cómo aprendemos? (ficticia) | Página B3 (ficticia)   | Aplicar                 |
      | ¿Cómo aprendemos? (ficticia) | Página B4 (ficticia)   | Cerrar                  |

  @javascript @pa_c03_002
  Scenario: Expand all, edit a page directly and collapse again (PA-C03-002A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    When I click on "Explore" "link" in the ".local-crea-mnav" "css_element"
    Then I should see "2 lessons · 12 h in this moment"
    And I should see "¿Qué es aprender? (ficticia)"
    And I should not see "Structure of pages"
    And I press "Expand all"
    And I should see "Collapse all"
    And I click on "Structure of pages" "text" in the "//section[contains(., '¿Qué es aprender? (ficticia)')]" "xpath_element"
    And I should see "Página A2 (ficticia)"
    And I click on "Edit" "button" in the "//div[contains(@class, 'local-crea-prow')][contains(., 'Página A2 (ficticia)')]" "xpath_element"
    And I should see "Lesson «¿Qué es aprender? (ficticia)» · position 2 of 4" in the ".modal-dialog" "css_element"
    And I set the field "Title" to "Página A2 revisada (ficticia)"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    And I should see "Página A2 revisada (ficticia)"
    And "Página A1 (ficticia)" "text" should appear before "Página A2 revisada (ficticia)" "text"
    And "Página A2 revisada (ficticia)" "text" should appear before "Página A3 (ficticia)" "text"
    And I should not see "Página B1 (ficticia)"
    And I press "Expand all"
    And I press "Collapse all"
    And I should not see "Página A2 revisada (ficticia)"
    And I should not see "Página B1 (ficticia)"
    And I should see "¿Cómo aprendemos? (ficticia)"

  @javascript @pa_c03_002
  Scenario: The ID adds a lesson and fixes the dedication of the module (PA-C03-002A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Explore" "link" in the ".local-crea-mnav" "css_element"
    When I press "+ Add lesson"
    And I set the field "Guiding question or title" to "¿Para qué aprendemos? (ficticia)"
    And I set the field "Didactic intention" to "Relacionar aprendizaje y propósito (ficticio)."
    And I set the field "Estimated dedication (hours)" to "4"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    Then I should see "3 lessons · 16 h in this moment"
    And "¿Cómo aprendemos? (ficticia)" "text" should appear before "¿Para qué aprendemos? (ficticia)" "text"
    And I click on "Module information" "link" in the ".local-crea-mnav" "css_element"
    And I should see "32 h still to specify"
    And I should see "Proposal of the curricular source · the ID fixes it"
    And I press "Fix dedication and typology"
    And I set the field "Dedication of the module (academic hours)" to "16"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    And I should see "Dedication complete"
    And I should see "Fixed by the ID"

  @pa_c03_002
  Scenario: The expert consults Explora without edition controls (PA-C03-002B)
    Given I log in as "carlos"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    When I click on "Explore" "link" in the ".local-crea-mnav" "css_element"
    Then I should see "Página A2 (ficticia)"
    And the "+ Add lesson" "button" should be disabled
    And "Edit" "button" should not exist in the "region-main" "region"
    And "Edit orientation" "button" should not exist in the "region-main" "region"
    And "+ Add page" "button" should not exist in the "region-main" "region"
    And I should see "Forum of prior knowledge"
    And I should see "Coming soon"
    And I click on "Module information" "link" in the ".local-crea-mnav" "css_element"
    And "Fix dedication and typology" "button" should not exist in the "region-main" "region"
