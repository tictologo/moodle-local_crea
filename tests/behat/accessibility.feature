@local @local_crea
Feature: Accessibility and continuity of editing across the MVP
  In order to trust the plugin beyond the visual path
  As the leader, the instructional designer, the expert and the designated supervisor
  We use every screen of the MVP with the keyboard, on a narrow screen and without losing typed text

  # People, scopes, projects and design are fictitious (D7, rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname           | email              |
      | marta    | Marta     | Salazar (ficticia) | marta@example.com  |
      | laura    | Laura     | Méndez (ficticia)  | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)    | carlos@example.com |
      | andres   | Andrés    | Vega (ficticio)    | andres@example.com |
    And the following "local_crea > scopes" exist:
      | idnumber | name                              |
      | FICT-PSI | Facultad de Psicología (ficticia) |
    And the following "local_crea > enablements" exist:
      | user   | scope    | func       |
      | marta  | FICT-PSI | leader     |
      | laura  | FICT-PSI | di         |
      | carlos | FICT-PSI | expert     |
      | andres | FICT-PSI | supervisor |
    And the following "local_crea > projects" exist:
      | scope    | code    | title                                 | status      | unitname   | priority |
      | FICT-PSI | VIR-024 | Psicología del aprendizaje (ficticio) | development | Psicología | high     |
    And the following "local_crea > assignments" exist:
      | user   | project | func       |
      | laura  | VIR-024 | di         |
      | carlos | VIR-024 | expert     |
      | andres | VIR-024 | supervisor |
    And the following "local_crea > commitments" exist:
      | project | kind    | datecurrent  |
      | VIR-024 | general | ##+10 days## |
    And the following "local_crea > templates" exist:
      | family    | familyname                    | version | package     | status    | publishref                 |
      | FICT-BASE | Curso modular CREA (ficticia) | 1       | CREA-base-1 | published | Acta 22 de 2026 (ficticia) |
    And the following "local_crea > modules" exist:
      | project | title                                 | typology   | hours |
      | VIR-024 | Fundamentos del aprendizaje           | foundation | 48    |
      | VIR-024 | Aplicación de teorías del aprendizaje | immersive  | 48    |
    And the following "local_crea > activities" exist:
      | module                      | moment      | modkind | title                         | hours | orientation                | evaluative | weight |
      | Fundamentos del aprendizaje | explore     | lesson  | ¿Cómo aprendemos? (ficticia)  | 16    | Acompaña (ficticia).       | none       |        |
      | Fundamentos del aprendizaje | share       | forum   | Foro de contraste (ficticio)  | 16    | Modera (ficticio).         | formative  |        |
      | Fundamentos del aprendizaje | demonstrate | assign  | Evidencia integradora (fict.) | 16    | Conserva la rúbrica (fic). | summative  | 40     |
    And the following "local_crea > pages" exist:
      | lesson                       | title                |
      | ¿Cómo aprendemos? (ficticia) | Conceptos (ficticia) |
    And the following "local_crea > observations" exist:
      | module                      | author | category | severity | statement                                |
      | Fundamentos del aprendizaje | carlos | disc     | blocking | Falta un ejemplo disciplinar (ficticio). |
    And the following "local_crea > pending items" exist:
      | project | responsible | action        | object        | status |
      | VIR-024 | carlos      | validate_disc | Módulo 1 · v1 | open   |

  @javascript @accessibility @pa_x_006
  Scenario: The leader's screens meet the accessibility standards, also on a narrow screen (PA-X-006A, PA-X-006B)
    Given I log in as "marta"
    When I visit "/local/crea/index.php"
    Then I should see "VIR-024"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/index.php?tab=commitments"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/index.php?tab=assignments"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/commitments.php"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/templates.php"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/calendar.php"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/pending.php"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/index.php"
    And I click on "+ Register initiative" "button"
    And I should see "Name of the initiative"
    And the ".modal-dialog" "css_element" should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I change viewport size to "375x812"
    And I visit "/local/crea/index.php"
    And I should see "VIR-024"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/calendar.php"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests

  @javascript @accessibility @pa_x_006
  Scenario: The ID's ficha meets the accessibility standards in every tab and tool (PA-X-006A, PA-X-006B)
    Given I log in as "laura"
    When I visit "/local/crea/index.php?view=mine"
    Then the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > tab=sum" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > tab=design&space=pres" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > tab=design&space=eval" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > tab=design&space=guide" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > tab=design&space=gen" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > tab=qa" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=info" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=explore" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=share" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=show" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=res" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=review" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=review&show=consist" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > module=1&stage=review&show=versions" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > show=decisions" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > show=structure" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024 > show=structurehist" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I am on the "VIR-024" "local_crea > syllabus" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I change viewport size to "375x812"
    And I am on the "VIR-024 > module=1&stage=explore" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests

  @javascript @accessibility @pa_x_006
  Scenario: The expert's review and inbox meet the accessibility standards (PA-X-006A, PA-X-006B)
    Given I log in as "carlos"
    When I am on the "VIR-024 > module=1&stage=review" "local_crea > project view" page
    Then I should see "Falta un ejemplo disciplinar (ficticio)."
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I visit "/local/crea/pending.php"
    And I should see "Validate the discipline of Módulo 1 · v1"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I change viewport size to "375x812"
    And I am on the "VIR-024 > module=1&stage=review" "local_crea > project view" page
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests

  @javascript @pa_x_006
  Scenario: Closing a dialogue with typed text asks before discarding it and returns the focus (PA-X-006A)
    Given I log in as "laura"
    And I am on the "VIR-024 > module=1&stage=explore" "local_crea > project view" page
    When I press "+ Add lesson"
    And I set the field "Guiding question or title" to "¿Para qué aprendemos? (ficticia)"
    And I click on "Cancel" "button" in the ".modal-footer" "css_element"
    Then I should see "Discard what you typed?"
    And I should see "This form has unsaved changes. If you close it now, they are lost."
    # Keeping the text: the dialogue stays open with it.
    And I click on "Cancel" "button" in the "Discard what you typed?" "dialogue"
    And the field "Guiding question or title" matches value "¿Para qué aprendemos? (ficticia)"
    # Dismissing the question with Escape also keeps the text, and the next close asks again (S22-6).
    And I click on "Cancel" "button" in the ".modal-footer" "css_element"
    And I should see "Discard what you typed?"
    And I press the escape key
    And I should not see "Discard what you typed?"
    And the field "Guiding question or title" matches value "¿Para qué aprendemos? (ficticia)"
    # Escape asks the same, from inside the dialogue.
    And I set the field "Didactic intention" to "Relacionar aprendizaje y propósito (ficticio)."
    And I press the escape key
    And I should see "Discard what you typed?"
    And I click on "Discard changes" "button" in the "Discard what you typed?" "dialogue"
    And I should not see "Guiding question or title"
    And the focused element is "+ Add lesson" "button"
    # An untouched dialogue closes without asking.
    And I press "+ Add lesson"
    And I click on "Cancel" "button" in the ".modal-footer" "css_element"
    And I should not see "Discard what you typed?"
    And I should not see "Guiding question or title"
    # The close button asks too; saving closes without asking.
    And I press "+ Add lesson"
    And I set the field "Guiding question or title" to "¿Para qué aprendemos? (ficticia)"
    And I click on "Close" "button" in the ".modal-header" "css_element"
    And I should see "Discard what you typed?"
    And I click on "Cancel" "button" in the "Discard what you typed?" "dialogue"
    And I set the field "Didactic intention" to "Relacionar aprendizaje y propósito (ficticio)."
    And I set the field "Estimated dedication (hours)" to "4"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    And I should not see "Discard what you typed?"
    And I should see "¿Para qué aprendemos? (ficticia)"
