@local @local_crea
Feature: Institutional decisions and declared availability of the Centro de dirección
  In order to resolve responsibilities without approving by silence
  As a leader, a DI and a designated supervisor
  We read and decide requests, suspend and resume projects and record declared availability

  # All people, scopes and projects are fictitious (rule 6 of CLAUDE.md).
  Background:
    Given the following "users" exist:
      | username | firstname | lastname           | email              |
      | marta    | Marta     | Salazar (ficticia) | marta@example.com  |
      | laura    | Laura     | Méndez (ficticia)  | laura@example.com  |
      | carlos   | Carlos    | Ruiz (ficticio)    | carlos@example.com |
      | andres   | Andrés    | Vega (ficticio)    | andres@example.com |
    And the following "local_crea > scopes" exist:
      | idnumber | name                             |
      | FICT-EDU | Formación transversal (ficticia) |
    And the following "local_crea > enablements" exist:
      | user   | scope    | func       |
      | marta  | FICT-EDU | leader     |
      | laura  | FICT-EDU | di         |
      | carlos | FICT-EDU | expert     |
      | andres | FICT-EDU | supervisor |
    And the following "local_crea > projects" exist:
      | scope    | code     | title                           | status      | mgmtstate |
      | FICT-EDU | CREA-002 | Comunicación escrita (ficticio) | development | active    |
      | FICT-EDU | CREA-006 | Fundamentos de investigación (ficticio) | development | suspended |
    And the following "local_crea > assignments" exist:
      | user   | project  | func       |
      | laura  | CREA-002 | di         |
      | carlos | CREA-002 | expert     |
      | andres | CREA-002 | supervisor |
      | laura  | CREA-006 | di         |
      | andres | CREA-006 | supervisor |
    And the following "local_crea > commitments" exist:
      | project  | kind    | datecurrent  |
      | CREA-002 | general | ##+20 days## |
      | CREA-006 | general | ##+30 days## |
    And the following "local_crea > decisions" exist:
      | project  | kind    | proposer | reason                                                    |
      | CREA-002 | suspend | laura    | La experta pide esperar un insumo institucional (ficticio). |
      | CREA-006 | cancel  | laura    | Solicitud conservada durante la suspensión (ficticio).    |

  @pa_c01_009
  Scenario: The leader reads the pending request without resolving it (PA-C01-009A)
    Given I log in as "marta"
    When I visit "/local/crea/index.php"
    Then I should see "Requires a decision"
    And I should see "Authorise temporary suspension"
    And I should see "Decides: Andrés Vega (ficticio) · Designated supervisor"
    And I should see "Requests of suspended projects remain kept and paused"
    And I should not see "Solicitud conservada durante la suspensión"
    And I should see "1" in the "[data-kpi='dec']" "css_element"
    And I reload the page
    And I should see "1" in the "[data-kpi='dec']" "css_element"

  @pa_c01_009
  Scenario: The designated supervisor sees the request he decides in his Home (PA-C01-009A)
    Given I log in as "andres"
    When I visit "/local/crea/index.php"
    Then I should see "Requires your decision"
    And I should see "Authorise temporary suspension"
    And "Review decision" "button" should exist

  @pa_c01_008
  Scenario: Assignments shows declared availability and «Not declared» without calculations (PA-C01-008A, PA-C01-008B)
    Given I log in as "marta"
    When I visit "/local/crea/index.php?tab=assignments"
    Then I should see "Laura Méndez (ficticia)"
    And I should see "Comunicación escrita (ficticio)"
    And I should see "Fundamentos de investigación (ficticio)"
    And I should see "Date kept · Paused"
    And I should see "Not declared"
    And I should see "No availability is assumed while there is no declaration."

  @javascript @pa_c01_009
  Scenario: The designated supervisor authorises the suspension with a reason (PA-C01-009A, PA-C01-009B)
    Given I log in as "andres"
    And I visit "/local/crea/index.php"
    When I click on "Review decision" "button"
    And I set the following fields in the ".modal-dialog" "css_element" to these values:
      | Decision                | Authorise and register                  |
      | Reason for the decision | Se espera el insumo institucional (ficticio). |
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then I should see "Suspended" in the "Comunicación escrita (ficticio)" "table_row"
    And I should see "0 pending requests"

  @javascript @pa_c01_008
  Scenario: The leader records a declaration with its source (PA-C01-008A)
    Given I log in as "marta"
    And I visit "/local/crea/index.php?tab=assignments"
    When I click on "Record declaration" "button" in the "//article[contains(., 'Laura Méndez (ficticia)')]" "xpath_element"
    And I set the following fields in the ".modal-dialog" "css_element" to these values:
      | Declared availability     | Reuniones de validación martes y jueves (ficticio). |
      | Source of the declaration | Correo a la dirección (ficticio)                    |
    And I click on "Save changes" "button" in the ".modal-dialog" "css_element"
    Then I should see "Reuniones de validación martes y jueves (ficticio)."
    And I should see "Correo a la dirección (ficticio)"
