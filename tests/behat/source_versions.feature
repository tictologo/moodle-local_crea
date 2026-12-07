@local @local_crea
Feature: Later versions of the curricular source and of the template, and the start of development
  In order to update the base of a project without overwriting it
  As the assigned instructional designer
  I correct a transcription, adopt another published template and start development when everything is met

  # People, scopes, projects, documents and templates are fictitious (D7, rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname          | email              |
      | laura    | Laura     | Méndez (ficticia) | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)   | carlos@example.com |
    And the following "local_crea > scopes" exist:
      | idnumber | name                             |
      | FICT-EDU | Formación transversal (ficticia) |
    And the following "local_crea > enablements" exist:
      | user   | scope    | func   |
      | laura  | FICT-EDU | di     |
      | carlos | FICT-EDU | expert |
    And the following "local_crea > projects" exist:
      | scope    | code    | title                               | status     | origin |
      | FICT-EDU | VIR-038 | Fundamentos de pedagogía (ficticio) | programmed | manual |
    And the following "local_crea > assignments" exist:
      | user   | project | func   |
      | laura  | VIR-038 | di     |
      | carlos | VIR-038 | expert |
    And the following "local_crea > templates" exist:
      | family    | familyname                    | version | package     | status    | publishref                 |
      | FICT-BASE | Curso modular CREA (ficticia) | 1       | CREA-base-1 | published | Acta 17 de 2026 (ficticia) |
      | FICT-BASE | Curso modular CREA (ficticia) | 2       | CREA-base-2 | published | Acta 21 de 2026 (ficticia) |

  @pa_c01_003
  Scenario: Only the assigned DI sees «Review conditions and start» on a programmed project (PA-C01-003B)
    Given I log in as "laura"
    When I visit "/local/crea/index.php?view=mine"
    Then I should see "Fundamentos de pedagogía (ficticio)"
    And "Review conditions and start" "button" should exist
    And I log out
    And I log in as "carlos"
    And I visit "/local/crea/index.php?view=mine"
    And I should see "Fundamentos de pedagogía (ficticio)"
    And "Review conditions and start" "button" should not exist

  @pa_c01_003 @javascript
  Scenario: Without an adopted source the start is blocked and explained (PA-C01-003B, PA-C02-001B)
    Given I log in as "laura"
    And I visit "/local/crea/index.php?view=mine"
    When I click on "Review conditions and start" "button"
    Then I should see "Start of development" in the ".modal-dialog" "css_element"
    And I should see "Approved and adopted curricular file" in the ".modal-dialog" "css_element"
    And I should see "Adopt the curricular source in the Syllabus tab." in the ".modal-dialog" "css_element"
    And I click on "Confirm start" "button" in the ".modal-footer" "css_element"
    And I should see "You cannot start yet: review the conditions marked." in the ".modal-dialog" "css_element"

  @pa_c02_003 @pa_c02_005 @javascript @_file_upload
  Scenario: The DI adopts, then adopts the newer template and corrects a transcription (PA-C02-003A, PA-C02-005A)
    Given I log in as "laura"
    And I am on the "VIR-038" "local_crea > syllabus" page
    And I upload "local/crea/tests/fixtures/curricular/syllabus_ficticio.pdf" file to "Approved institutional file *" filemanager
    And I set the following fields to these values:
      | id_docversion      | Acuerdo 09 de 2026 · versión 1 (ficticio) |
      | id_docdate_enabled | 1                                         |
      | id_f_code         | EDU-1101                                    |
      | id_f_program      | Licenciatura ficticia                       |
      | id_f_hours        | 96                                          |
      | id_f_general      | Objetivo general ficticio.                  |
      | id_f_essentials   | Objetivo esencial ficticio.                 |
      | id_f_modules      | Módulo ficticio · Tema 1                    |
    And I set the field "id_st_credits_abs" to "1"
    And I set the field "id_st_justification_abs" to "1"
    And I set the field "id_st_transversals_abs" to "1"
    And I set the field "id_st_modulehours_abs" to "1"
    And I set the field "id_st_methodology_abs" to "1"
    And I set the field "id_st_evaluation_abs" to "1"
    And I set the field "id_st_bibliography_abs" to "1"
    And I press "Adopt as curricular source"
    And I set the field "I checked that the transcription corresponds to the approved document and that the absences marked are not in it." to "1"
    And I set the field "Curso modular CREA (ficticia) · v1 · CREA-base-1" to "1"
    And I click on "Adopt" "button" in the ".modal-footer" "css_element"
    And I should see "Template: Curso modular CREA (ficticia) · v1 · CREA-base-1"
    And I should see "There is a newer published version of the template: v2. It does not apply by itself."
    When I click on "Adopt another published template" "button"
    And I set the field "Reason" to "La v2 mejora la presentación (ficticio)."
    And I click on "Adopt version" "button" in the ".modal-footer" "css_element"
    Then I should see "Template: Curso modular CREA (ficticia) · v2 · CREA-base-2"
    And I should not see "There is a newer published version of the template"
    When I click on "Update the curricular source" "button"
    And I set the field "Field" to "Subject code"
    And I click on "Continue" "button" in the ".modal-footer" "css_element"
    And I should see "Correct transcription" in the ".modal-dialog" "css_element"
    And I set the field "Corrected text, as it appears in the document" to "EDU-1102"
    And I set the field "Reason" to "Error al transcribir el código (ficticio)."
    And I click on "Record correction" "button" in the ".modal-footer" "css_element"
    Then I should see "Curricular version in force in CREA: 2."
    And I should see "EDU-1102"
