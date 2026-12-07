@local @local_crea
Feature: Presentation of five pages, tutoring guide and general resources
  In order to offer a coherent entry to the course and keep the tutor guide current
  As the assigned instructional designer
  I write only the own text of each transversal component and the rest is read from the activities of origin

  # People, scopes, projects, activities and resources are fictitious (D7, rule 6 of CLAUDE.md).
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
    And the following "local_crea > activities" exist:
      | module                                | moment  | modkind | title                        | hours | orientation                     |
      | Fundamentos del aprendizaje           | explore | lesson  | ¿Cómo aprendemos? (ficticia) | 4     | Acompaña la lectura (ficticia). |
      | Aplicación de teorías del aprendizaje | share   | forum   | Foro de contraste (ficticio) | 6     | Modera el contraste (ficticio). |
    And the following "local_crea > presentations" exist:
      | project | about                             | goals                                   | route                                     | support                                   |
      | VIR-024 | De qué trata el curso (ficticio). | Cómo lograrás los objetivos (ficticio). | La ruta combina tres momentos (ficticio). | Tu tutor responde en 24 horas (ficticio). |
    And the following "local_crea > needs" exist:
      | project | title                          | placement    | typology |
      | VIR-024 | Video de bienvenida (ficticio) | presentation | video    |
      | VIR-024 | Banco de lecturas (ficticio)   | course       | document |

  @pa_c03_005
  Scenario: Five pages, the route read from the origin and the student preview (PA-C03-005A, PA-C03-005B)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    When I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Presentation" "link" in the ".local-crea-tnav" "css_element"
    Then I should see "Know your learning route"
    And I should see "What are my commitments?"
    And I should see "Pending design" in the "#local-crea-pg-commitments" "css_element"
    And I should see "¿Cómo aprendemos? (ficticia) · 4 h" in the "#local-crea-pg-route" "css_element"
    And I should see "Foro de contraste (ficticio) · 6 h" in the "#local-crea-pg-route" "css_element"
    And the "Validate disciplinary" "button" should be disabled
    And I should see "The presentation is incomplete. It belongs to Carlos Ruiz (ficticio) · Expert."
    And I should see "No seed course associated yet"
    And I click on "Preview experience" "link"
    And I should see "Student view."
    And I should see "Video de bienvenida (ficticio) · Video"
    And I should not see "Banco de lecturas (ficticio)"
    And I should not see "Acompaña la lectura (ficticia)."
    And I should not see "Validate disciplinary"

  @javascript @pa_c03_005
  Scenario: The ID completes the fifth page and the presentation can be validated (PA-C03-005A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Presentation" "link" in the ".local-crea-tnav" "css_element"
    When I click on "Edit What are my commitments?" "button"
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    Then I should see "Write the content of the page: a mandatory page cannot be left empty." in the ".modal-dialog" "css_element"
    And I set the field "Specific orientations of the course" to "Participa cada semana (ficticio)."
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    And I should see "Participa cada semana (ficticio)." in the "#local-crea-pg-commitments" "css_element"
    And I should not see "The presentation is incomplete."
    And I should see "Record of the component"
    And I click on "Preview experience" "link"
    And I should see "Participa cada semana (ficticio)." in the ".modal-dialog" "css_element"

  @pa_c03_006
  Scenario: The guide reads the orientations of origin and stays internal (PA-C03-006A, PA-C03-006B)
    Given I log in as "carlos"
    And I am on the "VIR-024" "local_crea > project" page
    When I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Tutoring guide" "link" in the ".local-crea-tnav" "css_element"
    Then I should see "General orientations of the course"
    And I should see "Pending to be written"
    And I should see "Internal use of the tutor."
    And I should see "Modera el contraste (ficticio)." in the ".local-crea-guide" "css_element"
    And "Edit general orientations" "button" should not exist
    And I click on "Go to the origin →" "link" in the "//p[contains(., 'Foro de contraste (ficticio)')]" "xpath_element"
    And I should see "You are in the activity of origin."
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "General resources" "link" in the ".local-crea-tnav" "css_element"
    And I should see "Banco de lecturas (ficticio)"
    And I should see "Whole course" in the "//tr[contains(., 'Banco de lecturas (ficticio)')]" "xpath_element"
    And "+ Incorporate resource" "button" should not exist

  @javascript @pa_c03_006
  Scenario: The ID writes the general orientation and incorporates a general resource (PA-C03-006A)
    Given I log in as "laura"
    And I am on the "VIR-024" "local_crea > project" page
    And I click on "Design" "link" in the ".local-crea-ptabs2" "css_element"
    And I click on "Tutoring guide" "link" in the ".local-crea-tnav" "css_element"
    When I click on "Edit general orientations" "button"
    And I set the field "Orientation" to "Acompaña con retroalimentación semanal (ficticio)."
    And I click on "Save" "button" in the ".modal-footer" "css_element"
    Then I should see "Acompaña con retroalimentación semanal (ficticio)." in the ".local-crea-guide" "css_element"
    And I click on "General resources" "link" in the ".local-crea-tnav" "css_element"
    And I click on "+ Incorporate resource" "button"
    And I set the following fields to these values:
      | Name of the resource | Infografía de la ruta (ficticia)            |
      | Typology             | Infographic                                 |
      | Origin               | External curation                           |
      | Purpose              | Ubicar al estudiante en la ruta (ficticio). |
      | Transversal use      | Course presentation                         |
    And I click on "Incorporate" "button" in the ".modal-footer" "css_element"
    And I should see "Curation / availability to verify" in the "//tr[contains(., 'Infografía de la ruta (ficticia)')]" "xpath_element"
