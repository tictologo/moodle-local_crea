@local @local_crea
Feature: Curricular source of a project
  In order to design from an identifiable curricular base
  As the assigned instructional designer
  I adopt the Syllabus package or record the approved institutional document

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
    And the following "local_crea > projects" exist:
      | scope    | code    | title                        | status     | origin   | requestitemid |
      | FICT-EDU | VIR-031 | Ética profesional (ficticio) | programmed | syllabus | 990031        |
    And the following "local_crea > assignments" exist:
      | user   | project | func   |
      | laura  | VIR-038 | di     |
      | carlos | VIR-038 | expert |
      | laura  | VIR-031 | di     |
    And the following "local_crea > templates" exist:
      | family    | familyname                    | version | package     | status    | publishref                 |
      | FICT-BASE | Curso modular CREA (ficticia) | 1       | CREA-base-1 | published | Acta 17 de 2026 (ficticia) |

  @pa_c02_001
  Scenario: A draft with only a link is kept, but it cannot be adopted (PA-C02-001B)
    Given I log in as "laura"
    And I am on the "VIR-038" "local_crea > syllabus" page
    Then I should see "Record of the institutional document"
    And I set the field "id_f_code" to "EDU-1101"
    And I set the field "id_link" to "https://example.com/documento-ficticio"
    When I press "Save draft"
    Then I should see "Draft saved."
    And I should see "Curricular archive · record in preparation"
    And I press "Adopt as curricular source"
    And I should see "It cannot be adopted yet. Missing: Approved institutional file"
    And I should see "The draft is kept and the project stays in preparation"
    And the field "id_f_code" matches value "EDU-1101"

  @pa_c02_002
  Scenario: Nothing is preloaded and an absence is shown as such to the expert (PA-C02-002A, PA-C02-002B)
    Given I log in as "laura"
    And I am on the "VIR-038" "local_crea > syllabus" page
    Then the field "id_f_essentials" matches value ""
    And the field "id_f_general" matches value ""
    And I set the field "id_f_code" to "EDU-1101"
    And I set the field "id_st_transversals_abs" to "1"
    And I press "Save draft"
    And I log out
    And I log in as "carlos"
    And I am on the "VIR-038" "local_crea > syllabus" page
    Then I should see "Curricular source in preparation"
    And I should see "Absent from the document" in the "#local-crea-s-trans" "css_element"
    And I should see "Not recorded" in the "#local-crea-s-gen" "css_element"
    And I should not see "Save draft" in the "region-main" "region"

  @pa_c02_001
  Scenario: Without a package served by Syllabus nothing can be adopted (PA-C02-001A)
    Given I log in as "laura"
    When I am on the "VIR-031" "local_crea > syllabus" page
    Then I should see "The project cannot start: the curricular source and a template are not adopted yet"
    And I should see "Syllabus does not serve the package of this project right now."
    And I should not see "Review and adopt"

  @pa_c02_001 @javascript @_file_upload
  Scenario: The DI attaches the approved file, transcribes and adopts with a template (PA-C02-001A)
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
    When I press "Adopt as curricular source"
    Then I should see "Adopt curricular source and template" in the ".modal-dialog" "css_element"
    And I click on "Adopt" "button" in the ".modal-footer" "css_element"
    And I should see "Confirm the correspondence before adopting." in the ".modal-dialog" "css_element"
    And I set the field "I checked that the transcription corresponds to the approved document and that the absences marked are not in it." to "1"
    And I click on "Adopt" "button" in the ".modal-footer" "css_element"
    And I should see "Curricular archive and adopted version"
    And I should see "Template: Curso modular CREA (ficticia) · v1 · CREA-base-1"
    And I should see "Adopted by: Laura Méndez (ficticia)"
    And I should not see "Save draft" in the "region-main" "region"
