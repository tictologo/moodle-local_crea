@local @local_crea
Feature: Pending items, notices and the institutional calendar
  In order to know what each act of mine is awaited for and which days do not count
  As a person who works in CREA and as a leader
  We read our pending items without resolving them and keep the calendar of the scope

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
      | FICT-EDU | CREA-004 | Comunicación escrita (ficticio) | development | active    |
    And the following "local_crea > assignments" exist:
      | user   | project  | func       |
      | laura  | CREA-004 | di         |
      | carlos | CREA-004 | expert     |
      | andres | CREA-004 | supervisor |
    And the following "local_crea > pending items" exist:
      | project  | responsible | action        | object            | status   |
      | CREA-004 | carlos      | validate_disc | Módulo 1 · v1     | open     |
      | CREA-004 | carlos      | validate_disc | Módulo 2 · v1     | resolved |
      | CREA-004 | laura       | attend_return | Módulo 1 · v1     | open     |

  @pa_c07_001
  Scenario: Reading a pending item records the reading and resolves nothing (PA-C07-001A, PA-C07-001B)
    Given I log in as "carlos"
    When I visit "/local/crea/pending.php"
    Then I should see "To attend (1)"
    And I should see "Resolved or without effect (1)"
    And I should see "Validate the discipline of Módulo 1 · v1"
    And I should see "unread" in the "Validate the discipline of Módulo 1 · v1" "local_crea > pending item"
    And I should not see "Módulo 2 · v1"
    # Nobody reads the items of another.
    And I should not see "Attend the return"
    When I click on "Mark as read" "button" in the "Validate the discipline of Módulo 1 · v1" "local_crea > pending item"
    Then I should see "To attend (1)"
    And I should not see "unread" in the "Validate the discipline of Módulo 1 · v1" "local_crea > pending item"
    When I follow "Resolved or without effect (1)"
    Then I should see "Validate the discipline of Módulo 2 · v1"

  @pa_c07_004
  Scenario: Only the leader keeps the calendar; anybody enabled reads it (PA-C07-004A, PA-C07-004B)
    Given I log in as "marta"
    When I visit "/local/crea/calendar.php"
    Then I should see "Institutional calendar"
    And "+ Register non-working day" "button" should exist
    And I log out
    And I log in as "laura"
    And I visit "/local/crea/calendar.php"
    And I should see "Institutional calendar"
    And "+ Register non-working day" "button" should not exist
