@local @local_crea
Feature: Change of course structure with content
  In order to reorganise the modules without losing content, resources or observations
  As the instructional designer and the designated supervisor
  We propose, decide, apply and check a change of structure with its impact

  # People, scopes, projects and modules are fictitious (D7, rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname          | email              |
      | laura    | Laura     | Méndez (ficticia) | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)   | carlos@example.com |
      | andres   | Andrés    | Vega (ficticio)   | andres@example.com |
      | marta    | Marta     | Salazar (fict.)   | marta@example.com  |
    And the following "local_crea > scopes" exist:
      | idnumber | name                              |
      | FICT-PSI | Facultad de Psicología (ficticia) |
    And the following "local_crea > enablements" exist:
      | user   | scope    | func       |
      | laura  | FICT-PSI | di         |
      | carlos | FICT-PSI | expert     |
      | andres | FICT-PSI | supervisor |
      | marta  | FICT-PSI | leader     |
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
      | module                      | moment  | modkind | title                        | hours | orientation          |
      | Fundamentos del aprendizaje | explore | lesson  | ¿Cómo aprendemos? (ficticia) | 16    | Acompaña (ficticia). |

  @pa_c03_009
  Scenario: The ID sees the structure in force and only the ID proposes (PA-C03-009A)
    When I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    Then I should see "Structure in force: version 1."
    And I should see "Fundamentos del aprendizaje" in the ".local-crea-structure" "css_element"
    And I should see "96 h" in the ".local-crea-structure" "css_element"
    And "Propose change of structure" "button" should exist
    And I log out
    And I log in as "marta"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    And "Propose change of structure" "button" should not exist
    And I should see "acts on a project are not decided by the leader of the scope (D5)"

  @pa_c03_009
  Scenario: After applying, the previous structure stays whole and a general impediment waits for the check (PA-C03-009A)
    Given the following "local_crea > structure requests" exist:
      | project | status  |
      | VIR-024 | applied |
    When I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    Then I should see "General impediment · Associations after the change of structure EST-024-01"
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    And I should see "Applied · check associations"
    And I should see "Structure in force: version 2."
    And "Record check of associations" "button" should exist
    And I click on "Consult structure versions" "link"
    And I should see "Structure version 1 · kept"
    And I should see "¿Cómo aprendemos? (ficticia)"
    And I should see "Module 2" in the ".local-crea-structure" "css_element"

  @pa_c03_009
  Scenario: The designated supervisor sees the pending request and the ID waits (PA-C03-009B)
    Given the following "local_crea > structure requests" exist:
      | project | status  |
      | VIR-024 | pending |
    When I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    Then I should see "Pending decision"
    And "Propose change of structure" "button" should not exist
    And I should see "Request EST-024-01 waits for the decision of"
    And I log out
    And I log in as "andres"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    And "Review impact and decide" "button" should exist

  @pa_c03_009 @javascript
  Scenario: The designated supervisor authorises the proposal in its dialogue (PA-C03-009A)
    Given the following "local_crea > structure requests" exist:
      | project | status  |
      | VIR-024 | pending |
    When I log in as "andres"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    And I click on "Review impact and decide" "button"
    And I should see "Expected impact" in the ".modal-dialog" "css_element"
    And I set the field "Reason and conditions" to "Autorizada con condiciones ficticias."
    And I click on "Record decision" "button" in the ".modal-dialog" "css_element"
    Then I should see "Authorised" in the ".local-crea-structure" "css_element"
    And I should see "Autorizada con condiciones ficticias."

  @pa_c03_009 @javascript
  Scenario: The ID proposes a new order in its dialogue (PA-C03-009A)
    When I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    And I click on "Propose change of structure" "button"
    And I set the field "position0" to "2"
    And I set the field "position1" to "1"
    And I set the field "Reason and support in the adopted curricular version" to "Orden ficticio de la versión adoptada."
    And I set the field "Inventory and treatment of content, resources, observations and Moodle associations" to "Inventario ficticio."
    And I set the field "Impact on commitments and availability; say whether it needs a separate rescheduling" to "Sin impacto ficticio."
    And I set the field "The retired content will stay in the previous record; Moodle associations are kept until their express check." to "1"
    And I click on "Send to the designated supervisor" "button" in the ".modal-dialog" "css_element"
    Then I should see "Pending decision" in the ".local-crea-structure" "css_element"
    And "Propose change of structure" "button" should not exist

  @pa_c03_009 @javascript
  Scenario: The ID applies the authorised change and records the check in their dialogues (PA-C03-009A)
    Given the following "local_crea > structure requests" exist:
      | project | status     |
      | VIR-024 | authorized |
    When I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Course structure" "link" in the ".local-crea-pacts" "css_element"
    And I click on "Apply authorised structure" "button"
    And I set the field "Record of the application and treatment of the retired content" to "Constancia ficticia."
    And I click on "Apply" "button" in the ".modal-dialog" "css_element"
    Then I should see "Structure in force: version 2."
    And I click on "Record check of associations" "button"
    And I set the field "Later inventory, associations verified and discrepancies solved" to "Comprobación ficticia."
    And I set the field "I checked contents, resources, activities, seed associations and the treatment of the retired elements. No discrepancy is left unsolved." to "1"
    And I click on "Record check" "button" in the ".modal-dialog" "css_element"
    And I should not see "General impediment"
