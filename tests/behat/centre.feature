@local @local_crea
Feature: Centro de dirección: projects, indicators and «Registrar iniciativa»
  In order to prioritise decisions I can check
  As the leader of a scope
  I need explainable indicators, a filterable portfolio and a wizard to register and program initiatives

  # All people, scopes and projects are fictitious (rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname           | email              |
      | marta    | Marta     | Salazar (ficticio) | marta@example.com  |
      | laura    | Laura     | Méndez (ficticio)  | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)    | carlos@example.com |
      | andres   | Andrés    | Vega (ficticio)    | andres@example.com |
      | julian   | Julián    | Ortiz (ficticio)   | julian@example.com |
    And the following "local_crea > scopes" exist:
      | idnumber | name                              |
      | FICT-PSI | Facultad de Psicología (ficticia) |
      | FICT-EDU | Facultad de Educación (ficticia)  |
    And the following "local_crea > enablements" exist:
      | user   | scope    | func       |
      | marta  | FICT-PSI | leader     |
      | laura  | FICT-PSI | di         |
      | carlos | FICT-PSI | expert     |
      | andres | FICT-PSI | supervisor |
      | julian | FICT-EDU | leader     |
    And the following "local_crea > projects" exist:
      | scope    | code     | title                                         | status      | unitname                 | priority |
      | FICT-PSI | VIR-024  | Psicología del aprendizaje (ficticio)         | development | Psicología               | high     |
      | FICT-PSI | CREA-004 | Comunicación escrita (ficticio)               | development | Formación transversal    | medium   |
      | FICT-PSI | INI-001  | Introducción a la inteligencia artificial (ficticio) | initiative | Facultad de Ingeniería |          |
      | FICT-EDU | VIR-031  | Metodología de la investigación (ficticio)    | development | Educación                | medium   |
    And the following "local_crea > assignments" exist:
      | user   | project | func       |
      | laura  | VIR-024 | di         |
      | carlos | VIR-024 | expert     |
      | andres | VIR-024 | supervisor |
    And the following "local_crea > commitments" exist:
      | project  | kind    | datecurrent   |
      | VIR-024  | general | ##+10 days##  |
      | CREA-004 | general | ##-3 days##   |
    And the following "local_crea > dependencies" exist:
      | project | statement                       | impediment |
      | VIR-024 | Módulo 2 · v1 (ficticio)        | 1          |

  @pa_c01_006
  Scenario: The four indicators count their records and open the same detail (PA-C01-006A)
    Given I log in as "marta"
    When I visit "/local/crea/index.php"
    Then I should see "Project management centre"
    And I should see "Departmental direction · Facultad de Psicología (ficticia)"
    And I should see "1" in the "[data-kpi='ini']" "css_element"
    And I should see "2" in the "[data-kpi='act']" "css_element"
    And I should see "1" in the "[data-kpi='ven']" "css_element"
    And I click on "[data-kpi='ven']" "css_element"
    And I should see "Indicator: Overdue general commitments"
    And I should see "Comunicación escrita (ficticio)"
    And I should not see "Psicología del aprendizaje (ficticio)"
    And I should see "Overdue" in the "Comunicación escrita (ficticio)" "table_row"

  @pa_c01_006
  Scenario: A block is a detail and a filter, not a fifth indicator nor a suspension (PA-C01-006B)
    Given I log in as "marta"
    When I visit "/local/crea/index.php"
    Then "[data-kpi]" "css_element" should exist
    And I should see "Project impediment · Módulo 2 · v1 (ficticio)" in the "Psicología del aprendizaje (ficticio)" "table_row"
    And I should see "In development" in the "Psicología del aprendizaje (ficticio)" "table_row"
    And I set the field "Blocks" to "Project impediment"
    And I press "Filter"
    And I should see "1 of 3 records"
    And I should see "Psicología del aprendizaje (ficticio)"
    And I should not see "Comunicación escrita (ficticio)"

  @pa_c01_005
  Scenario: Filter Psicología, open the project and come back with the filter kept (PA-C01-005A)
    Given I log in as "marta"
    And I visit "/local/crea/index.php"
    When I set the field "Search project or person in charge" to "Psicología"
    And I press "Filter"
    Then I should see "Psicología del aprendizaje (ficticio)"
    And I should not see "Comunicación escrita (ficticio)"
    And I click on "Open project →" "link" in the "Psicología del aprendizaje (ficticio)" "table_row"
    And I should see "VIR-024" in the ".local-crea-pcrumb" "css_element"
    And I should see "Psicología del aprendizaje (ficticio)" in the ".local-crea-ptop h2" "css_element"
    And I should see "Laura Méndez (ficticio)"
    And I should see "Carlos Ruiz (ficticio)"
    And I should see "Andrés Vega (ficticio)"
    And I click on "← Direction centre" "link"
    And the field "Search project or person in charge" matches value "Psicología"
    And I should not see "Comunicación escrita (ficticio)"

  @pa_c01_005
  Scenario: The link of a project of another scope gives nothing (PA-C01-005B)
    Given I log in as "julian"
    When I am on the "VIR-024" "local_crea > project" page
    Then I should see "You do not have access to this content"
    And I should not see "Psicología del aprendizaje (ficticio)"
    And I should not see "Laura Méndez (ficticio)"
    And I visit "/local/crea/index.php"
    And I should see "Metodología de la investigación (ficticio)"
    And I should not see "Psicología del aprendizaje (ficticio)"

  @pa_c01_005
  Scenario: The DI sees her projects by assignment and no Centre (PA-C01-005A)
    Given I log in as "laura"
    When I visit "/local/crea/index.php"
    Then I should see "My projects"
    And I should see "Psicología del aprendizaje (ficticio)"
    And I should not see "Comunicación escrita (ficticio)"
    And I should not see "Direction centre"

  @javascript @pa_c01_001
  Scenario: Save an incomplete initiative and open it again (PA-C01-001A)
    Given I log in as "marta"
    And I visit "/local/crea/index.php"
    When I click on "+ Register initiative" "button"
    And I set the following fields in the ".modal-dialog" "css_element" to these values:
      | Name of the initiative | Gestión ambiental (ficticio)       |
      | Requesting unit        | Facultad de Ingeniería (ficticia) |
      | Purpose                | Propósito ficticio.               |
    And I click on "Save initiative" "button" in the ".modal-dialog" "css_element"
    Then I should see "saved as «Initiative to program»"
    And I should see "2" in the "[data-kpi='ini']" "css_element"
    And I should see "Initiative to program" in the "Gestión ambiental (ficticio)" "table_row"
    And I click on "Program" "button" in the "Gestión ambiental (ficticio)" "table_row"
    And the field "Name of the initiative" matches value "Gestión ambiental (ficticio)"
    And the field "Purpose" matches value "Propósito ficticio."

  @javascript @pa_c01_001 @pa_c01_002
  Scenario: Confirm as Programado without minimums names what is missing and keeps the draft (PA-C01-001B, PA-C01-002B)
    Given I log in as "marta"
    And I visit "/local/crea/index.php"
    When I click on "Program" "button" in the "Introducción a la inteligencia artificial (ficticio)" "table_row"
    And I set the following fields in the ".modal-dialog" "css_element" to these values:
      | Requesting unit | Facultad de Ingeniería (ficticia) |
      | Purpose         | Preparar una oferta ficticia.     |
    And I click on "Continue" "button" in the ".modal-dialog" "css_element"
    And I click on "Continue" "button" in the ".modal-dialog" "css_element"
    And I click on "Continue" "button" in the ".modal-dialog" "css_element"
    And I click on "Confirm as Programmed" "button" in the ".modal-dialog" "css_element"
    Then I should see "It was not programmed. The draft is saved."
    And I should see "The initial assessment of the DI is missing."
    And I click on "Cancel" "button" in the ".modal-dialog" "css_element"
    And I reload the page
    And I should see "Initiative to program" in the "Introducción a la inteligencia artificial (ficticio)" "table_row"
    And I should see "1" in the "[data-kpi='ini']" "css_element"

  @javascript @pa_c01_002
  Scenario: Program with the DI assessment, a dependency and a pending syllabus (PA-C01-002A)
    Given I log in as "marta"
    And I visit "/local/crea/index.php"
    When I click on "Program" "button" in the "Introducción a la inteligencia artificial (ficticio)" "table_row"
    And I set the following fields in the ".modal-dialog" "css_element" to these values:
      | Requesting unit                   | Facultad de Ingeniería (ficticia) |
      | Requester · required to program   | Dirección de programa (ficticia)  |
      | Purpose                           | Preparar una oferta ficticia.     |
      | Priority                          | High                              |
      | Reason for the priority           | Solicitud ficticia.               |
    And I click on "Continue" "button" in the ".modal-dialog" "css_element"
    And I set the following fields in the ".modal-dialog" "css_element" to these values:
      | Initial scope                     | Cuatro módulos ficticios.         |
      | DI · Project director             | Laura Méndez (ficticio)           |
      | Subject expert                    | Carlos Ruiz (ficticio)            |
      | Syllabus availability             | Pending reception                 |
      | Dependencies, availability and people in charge of resolving pending items | Confirmar el syllabus. |
      | Person in charge of resolving it  | Dirección de programa (ficticia)  |
      | Condition of resolution           | Syllabus recibido.                |
    And I click on "Continue" "button" in the ".modal-dialog" "css_element"
    And I set the following fields in the ".modal-dialog" "css_element" to these values:
      | Planned start                     | ##+7 days##                       |
      | Proposed general commitment       | ##+90 days##                      |
      | Initial assessment of the DI and agreement with the leader | Disponibilidad revisada (ficticio). |
    And I click on "Continue" "button" in the ".modal-dialog" "css_element"
    And I click on "Confirm as Programmed" "button" in the ".modal-dialog" "css_element"
    Then I should see "programmed. The leader's decision is recorded"
    And I should see "Programmed" in the "Introducción a la inteligencia artificial (ficticio)" "table_row"
    And I should see "0" in the "[data-kpi='ini']" "css_element"
    And I should see "3" in the "[data-kpi='act']" "css_element"
