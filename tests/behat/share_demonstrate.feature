@local @local_crea
Feature: Comparte and Demuestra of a module
  In order to align interactions and evidence with the objectives
  As the assigned instructional designer
  I specify the activities in their origin and the matrix and the guide read them

  # People, scopes, projects and activities are fictitious (D7, rule 6 of CLAUDE.md).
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
      | project | title                       | typology   | hours |
      | VIR-024 | Fundamentos del aprendizaje | foundation | 48    |
    And the following "local_crea > activities" exist:
      | module                      | moment      | modkind | title                                     | hours | modality      | evaluative | weight | criteria                          | orientation                         |
      | Fundamentos del aprendizaje | share       | forum   | Socialización de experiencias (ficticia)  | 8     | collaborative | formative  |        |                                   | Orientar el contraste (ficticio).   |
      | Fundamentos del aprendizaje | demonstrate | assign  | Evidencia del objetivo esencial (ficticia) | 16    | individual    | summative  | 26.67  | Coherencia conceptual (ficticios). | Conservar la rúbrica (ficticio).    |

  @pa_c03_003
  Scenario: The matrix and the guide read each activity and lead to its origin (PA-C03-003A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    When I click on "Demonstrate" "link" in the ".local-crea-mnav" "css_element"
    Then I should see "1 activities · 16 h in this moment"
    And I should see "ASSIGNMENT · 16 h · 0 resources"
    And I should see "EO 1: 26.67"
    And I should see "Coherencia conceptual (ficticios)."
    And I click on "Share" "link" in the ".local-crea-mnav" "css_element"
    And I should see "FORUM · 8 h · 0 resources"
    And I should see "Collaborative"
    And I should see "Formative"
    And I should not see "Evaluation criteria"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Assessment system" "link" in the ".local-crea-tnav" "css_element"
    And I should see "EO 1" in the ".local-crea-matrix" "css_element"
    And I should see "Module 1 · Demonstrate · Summative" in the ".local-crea-matrix" "css_element"
    And I should see "Essential 26.67 / 80 %"
    And I should see "Module 1 · Share · Formative" in the ".local-crea-matrix" "css_element"
    And I click on "Activity" "link" in the "//tr[contains(., 'Evidencia del objetivo esencial (ficticia)')]" "xpath_element"
    And I should see "You are in the activity of origin."
    And I should see "The matrix reads the contribution of this activity. It is changed here, with «Edit»."

  @javascript @pa_c03_003
  Scenario: A contribution to the formative forum is refused; the summative one is edited in its origin (PA-C03-003B)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Share" "link" in the ".local-crea-mnav" "css_element"
    And I press "Expand all"
    When I click on "Edit" "button" in the "//section[contains(., 'Socialización de experiencias (ficticia)')]" "xpath_element"
    And I set the field "EO 1" to "10"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    Then I should see "A formative activity does not contribute to the integral matrix." in the ".modal-dialog" "css_element"
    And I click on "Cancel" "button" in the ".modal-footer" "css_element"
    # The refused value is discarded on purpose (S20-1).
    And I click on "Discard changes" "button" in the "Discard what you typed?" "dialogue"
    And I click on "Demonstrate" "link" in the ".local-crea-mnav" "css_element"
    And I press "Expand all"
    And I click on "Edit" "button" in the "//section[contains(., 'Evidencia del objetivo esencial (ficticia)')]" "xpath_element"
    And I set the field "EO 1" to "40"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    And I should see "EO 1: 40"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Assessment system" "link" in the ".local-crea-tnav" "css_element"
    And I should see "Essential 40.00 / 80 %"

  @javascript @pa_c03_003
  Scenario: The ID adds an activity of Comparte (PA-C03-003A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    And I click on "Share" "link" in the ".local-crea-mnav" "css_element"
    When I press "+ Add activity"
    And I set the field "Title" to "Debate de enfoques (ficticio)"
    And I set the field "Didactic intention" to "Contrastar enfoques en un caso (ficticio)."
    And I set the field "Estimated dedication (hours)" to "4"
    And I set the field "Modality" to "Collaborative"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    Then I should see "2 activities · 12 h in this moment"
    And "Socialización de experiencias (ficticia)" "text" should appear before "Debate de enfoques (ficticio)" "text"

  @pa_c03_003
  Scenario: The expert consults Comparte and Demuestra without edition controls (PA-C03-003B)
    Given I log in as "carlos"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Fundamentos del aprendizaje" "link" in the ".local-crea-mcards" "css_element"
    When I click on "Demonstrate" "link" in the ".local-crea-mnav" "css_element"
    Then I should see "Evidencia del objetivo esencial (ficticia)"
    And the "+ Add activity" "button" should be disabled
    And "Edit" "button" should not exist in the "region-main" "region"
