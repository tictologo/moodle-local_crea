@local @local_crea @javascript
Feature: Commitments and rescheduling of the general commitment
  In order to keep commitments traceable
  As a leader, a DI and a designated supervisor
  We compare dates, request a change and authorise it with its history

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
      | scope    | code     | title                            | status      | mgmtstate |
      | FICT-EDU | CREA-004 | Comunicación escrita (ficticio)  | development | active    |
      | FICT-EDU | CREA-006 | Fundamentos de investigación (f) | development | suspended |
    And the following "local_crea > assignments" exist:
      | user   | project  | func       |
      | laura  | CREA-004 | di         |
      | carlos | CREA-004 | expert     |
      | andres | CREA-004 | supervisor |
    And the following "local_crea > commitments" exist:
      | project  | kind         | datecurrent      |
      | CREA-004 | requested    | ##3 days ago##   |
      | CREA-004 | startplanned | ##35 days ago##  |
      | CREA-004 | general      | ##3 days ago##   |
      | CREA-006 | general      | ##+20 days##     |

  @pa_c01_007
  Scenario: The leader sees the commitments in their groups (PA-C01-007A)
    Given I log in as "marta"
    When I visit "/local/crea/commitments.php"
    Then I should see "Active with commitment (1)"
    And I should see "Suspended · Dates kept, actions paused (1)"
    And I should see "Overdue" in the "Comunicación escrita (ficticio)" "table_row"
    And I should see "Laura Méndez (ficticia)" in the "Comunicación escrita (ficticio)" "table_row"

  @pa_c01_007
  Scenario: The DI requests a new date and the designated supervisor authorises it (PA-C01-007A, PA-C01-007B)
    Given I log in as "laura"
    And I visit "/local/crea/commitments.php"
    And I click on "Consult" "button" in the "Comunicación escrita (ficticio)" "table_row"
    # The DI cannot move the general commitment directly (PA-C01-007B).
    And "Reschedule" "button" should not exist in the ".modal-dialog" "css_element"
    When I click on "Request a date change" "button" in the ".modal-dialog" "css_element"
    And I set the following fields to these values:
      | date[day]      | ##wednesday +4 weeks##%d## |
      | date[month]    | ##wednesday +4 weeks##%B## |
      | date[year]     | ##wednesday +4 weeks##%Y## |
      | keepnonworking | 1                          |
      | Reason         | La revisión de actividades tomó más tiempo del previsto (ficticio). |
    And I click on "Save changes" "button" in the "Request to change the general commitment" "dialogue"
    Then I should see "Pending request:" in the "Comunicación escrita (ficticio)" "table_row"
    And I log out
    And I log in as "andres"
    And I visit "/local/crea/commitments.php"
    And I click on "Consult" "button" in the "Comunicación escrita (ficticio)" "table_row"
    And I click on "Decide the request" "button" in the ".modal-dialog" "css_element"
    # The request falls on a Wednesday: no authorisation to keep a non-working day is offered (Antigravity S7, 7.4).
    And "input[type=checkbox][name=keepnonworking]" "css_element" should not exist in the ".modal-dialog" "css_element"
    And I set the following fields to these values:
      | Decision       | Authorise and register |
      | Reason for the decision | Se autoriza con la disponibilidad confirmada (ficticio). |
    And I click on "Save changes" "button" in the "Decision of the designated supervisor · Reschedule reception by EV" "dialogue"
    And I should not see "Pending request:" in the "Comunicación escrita (ficticio)" "table_row"
    And I should not see "Overdue" in the "Comunicación escrita (ficticio)" "table_row"
    And I click on "Consult" "button" in the "Comunicación escrita (ficticio)" "table_row"
    And I should see "Request authorised" in the ".modal-dialog" "css_element"
    And I should see "General commitment rescheduled" in the ".modal-dialog" "css_element"
    And I should see "does not mean reception by Virtual Experience" in the ".modal-dialog" "css_element"

  @pa_c01_007
  Scenario: The Centro opens Compromisos from its tab (PA-C01-007A)
    Given I log in as "marta"
    When I visit "/local/crea/index.php?tab=commitments"
    Then I should see "Active with commitment (1)"
    And I should see "Original commitment"
