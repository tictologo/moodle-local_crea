<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Data generator for local_crea.
 *
 * Writes fixtures straight to the tables, without the domain services, so tests can build any
 * state (also inconsistent ones, to prove that access_service rejects them). All data is
 * fictitious and marked as such (rule 6 of CLAUDE.md).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_crea_generator extends component_generator_base {
    /** @var int Counter for unique idnumbers. */
    protected $scopecount = 0;

    /**
     * Reset the counters between tests.
     */
    public function reset() {
        $this->scopecount = 0;
    }

    /**
     * Create a scope.
     *
     * @param array $record
     * @return stdClass
     */
    public function create_scope(array $record = []): stdClass {
        global $DB;

        $this->scopecount++;
        $now = time();
        $record = (object)array_merge([
            'name' => 'Facultad de Psicología (ficticia) ' . $this->scopecount,
            'idnumber' => 'FICT-SCOPE-' . $this->scopecount,
            'description' => 'Ámbito ficticio para pruebas.',
            'syllabusunits' => '',
            'status' => 'active',
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_scope', $record);
        return $record;
    }

    /**
     * Enable a person in a scope.
     *
     * @param array $record Needs scopeid, userid and func.
     * @return stdClass
     */
    public function create_enablement(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'timestart' => $now - DAYSECS,
            'timeend' => 0,
            'grantedby' => get_admin()->id,
            'reason' => 'Habilitación ficticia de prueba.',
            'timerevoked' => 0,
            'revokedby' => 0,
            'declaredby' => 0,
            'recordedby' => 0,
            'timedeclared' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_enablement', $record);
        return $record;
    }

    /**
     * Create a project. Defaults to the fictitious VIR-024 of the prototype canon (P7).
     *
     * @param array $record Needs scopeid.
     * @return stdClass
     */
    public function create_project(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'code' => 'VIR-024',
            'title' => 'Psicología del aprendizaje (ficticio)',
            'origin' => 'manual',
            'status' => 'development',
            'mgmtstate' => 'active',
            'revision' => 0,
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_project', $record);
        return $record;
    }

    /**
     * Assign a person to a function in a project.
     *
     * @param array $record Needs projectid, userid and func.
     * @return stdClass
     */
    public function create_assignment(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'combined' => 0,
            'competence' => null,
            'timestart' => $now - DAYSECS,
            'timeend' => 0,
            'assignedby' => get_admin()->id,
            'reason' => 'Asignación ficticia de prueba.',
            'pendingtransfer' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_assignment', $record);
        return $record;
    }

    /**
     * Create a commitment of a project. Dates accept a timestamp or a strtotime() text («## today ##»).
     *
     * @param array $record Needs projectid, kind and datecurrent.
     * @return stdClass
     */
    public function create_commitment(array $record): stdClass {
        global $DB;

        $now = time();
        foreach (['datecurrent', 'dateoriginal'] as $field) {
            if (isset($record[$field]) && !is_numeric($record[$field])) {
                $record[$field] = strtotime($record[$field]);
            }
        }
        $record = (object)array_merge([
            'objecttype' => null,
            'objectid' => null,
            'dateoriginal' => $record['datecurrent'] ?? 0,
            'responsibleid' => 0,
            'status' => 'agreed',
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_commitment', $record);
        return $record;
    }

    /**
     * Create a dependency of a project.
     *
     * @param array $record Needs projectid and statement.
     * @return stdClass
     */
    public function create_dependency(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'objecttype' => null,
            'objectid' => null,
            'responsibleid' => 0,
            'responsiblename' => 'Responsable ficticio',
            'resolvecondition' => 'Condición ficticia.',
            'duedate' => 0,
            'impediment' => 0,
            'status' => 'open',
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_dependency', $record);
        return $record;
    }

    /**
     * Create a decision (pending request by default).
     *
     * @param array $record projectid, kind, proposerid, reason.
     * @return stdClass
     */
    public function create_decision(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'targetdate' => 0,
            'status' => 'pending',
            'conditions' => null,
            'decidedby' => 0,
            'timedecided' => 0,
            'replacedby' => 0,
            'baserevision' => 0,
            'payload' => json_encode(['proposal' => '', 'files' => []]),
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_decision', $record);
        return $record;
    }

    /**
     * Fictitious template version (D7): a manifest like the one development prepares, already registered.
     *
     * @param array $record family, version; optional familyname, package, status (prepared, published,
     *        withdrawn), publishref, withdrawreason, components (comma separated), changes (separated by «|»).
     * @return stdClass Row of local_crea_template.
     */
    public function create_template(array $record): stdClass {
        global $DB;

        $version = (int)$record['version'];
        $family = (string)($record['family'] ?? 'FICT-BASE');
        $components = array_map('trim', explode(',', (string)($record['components'] ??
            'Registro curricular,Presentación del curso,Actividades y lecciones,Guía del tutor,Guiones')));
        $manifest = [
            'family' => ['idnumber' => $family, 'name' => (string)($record['familyname'] ?? 'Curso modular (ficticia)')],
            'version' => $version,
            'package' => (string)($record['package'] ?? 'FICT-base-' . $version),
            'kinds' => ['syllabus', 'design', 'delivery'],
            'components' => array_map(fn($c) => ['key' => 'c' . substr(sha1($c), 0, 8), 'name' => $c], $components),
            'changes' => array_values(array_filter(array_map('trim', explode('|', (string)($record['changes'] ??
                'Versión ficticia para pruebas.'))))),
        ];
        $content = \local_crea\local\evidence\canonical_json::encode($manifest);
        $status = (string)($record['status'] ?? 'prepared');
        $now = time();
        $row = (object)[
            'familyidnumber' => $family,
            'familyname' => $manifest['family']['name'],
            'version' => $version,
            'packageref' => $manifest['package'],
            'manifest' => $content,
            'sha256' => hash('sha256', $content),
            'status' => $status,
            'preparedby' => (int)get_admin()->id,
            'timeprepared' => $now - 30 * DAYSECS,
            'publishedby' => $status === 'prepared' ? 0 : (int)($record['publishedby'] ?? get_admin()->id),
            'timepublished' => $status === 'prepared' ? 0 : $now - 20 * DAYSECS,
            'publishref' => $status === 'prepared' ? null : (string)($record['publishref'] ?? 'Acta ficticia ' . $version),
            'withdrawnby' => $status === 'withdrawn' ? (int)get_admin()->id : 0,
            'timewithdrawn' => $status === 'withdrawn' ? $now - 10 * DAYSECS : 0,
            'withdrawreason' => $status === 'withdrawn' ? (string)($record['withdrawreason'] ?? 'Motivo ficticio.') : null,
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = (int)$DB->insert_record('local_crea_template', $row);
        return $row;
    }
    /**
     * Module of the design (S11), as the start of the development leaves it.
     *
     * @param array $record Needs projectid and title; optional typology, hours (whole hours), sortorder,
     *        objectiveuuid, status.
     * @return stdClass
     */
    public function create_module(array $record): stdClass {
        global $DB;

        $projectid = (int)$record['projectid'];
        $order = (int)($record['sortorder'] ?? ($DB->count_records('local_crea_module', ['projectid' => $projectid]) + 1));
        $now = time();
        $row = (object)[
            'projectid' => $projectid,
            'uuid' => \core\uuid::generate(),
            'objectiveuuid' => (string)($record['objectiveuuid'] ?? 'm' . $order),
            'sortorder' => $order,
            'title' => $record['title'] ?? null,
            'typology' => $record['typology'] ?? null,
            'hours' => isset($record['hours']) && $record['hours'] !== '' ? (int)round((float)$record['hours'] * 100) : null,
            'status' => (string)($record['status'] ?? 'active'),
            'version' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = $DB->insert_record('local_crea_module', $row);
        // A started project took its modules from the essential objectives of its adopted source (S11-1): the
        // objective is there too, so the matrix does not read the module as retired (S15-6).
        $curricular = $this->adopted_source($projectid);
        if (!$DB->record_exists('local_crea_objective', ['curricularid' => $curricular->id, 'uuid' => $row->objectiveuuid])) {
            $DB->insert_record('local_crea_objective', (object)['curricularid' => $curricular->id,
                'uuid' => $row->objectiveuuid, 'essential' => 1, 'statement' => (string)($row->title ?? $row->objectiveuuid),
                'sortorder' => $order, 'provenance' => 'transcribed']);
        }
        return $row;
    }

    /**
     * The adopted source of a project; a minimal fictitious one is adopted when there is none.
     *
     * @param int $projectid
     * @return stdClass
     */
    private function adopted_source(int $projectid): stdClass {
        global $DB;
        $curricular = $DB->get_record('local_crea_curricular', ['projectid' => $projectid, 'status' => 'adopted']);
        if (!$curricular) {
            $now = time();
            // An intact minimal record: its fixed copy identifies its (absent) document, as the service checks (S9-10).
            $snapshot = json_encode(['document' => ['docdate' => 0, 'docversion' => '', 'fileid' => 0, 'filesha256' => '',
                'link' => '']]);
            $curricular = (object)['projectid' => $projectid, 'version' => 1, 'origin' => 'manual', 'snapshot' => $snapshot,
                'sha256' => hash('sha256', $snapshot), 'status' => 'adopted', 'timeadopted' => $now, 'timecreated' => $now,
                'timemodified' => $now];
            $curricular->id = (int)$DB->insert_record('local_crea_curricular', $curricular);
        }
        return $curricular;
    }

    /**
     * Transversal objective of the adopted source of a project (S14), as a manual record leaves it (uuid t<k>).
     * When the project has no adopted source yet, a minimal fictitious one is adopted first.
     *
     * @param array $record projectid, statement.
     * @return stdClass The objective.
     */
    public function create_transversal(array $record): stdClass {
        global $DB;

        $projectid = (int)$record['projectid'];
        $curricular = $this->adopted_source($projectid);
        $k = $DB->count_records('local_crea_objective', ['curricularid' => $curricular->id, 'essential' => 0]) + 1;
        $row = (object)['curricularid' => $curricular->id, 'uuid' => 't' . $k, 'essential' => 0,
            'statement' => (string)$record['statement'], 'sortorder' => $k, 'provenance' => 'transcribed'];
        $row->id = (int)$DB->insert_record('local_crea_objective', $row);
        return $row;
    }

    /**
     * Create a lesson or activity of a module (S12, S13). Hours in hours; moment explore by default.
     *
     * @param array $record moduleid, title; moment, modkind, intention, hours, orientation, modality, evaluative,
     *                      criteria, weight (percentage points to the essential objective of the module), ot1 and ot2
     *                      (percentage points to the transversal objectives t1 and t2), sortorder.
     * @return stdClass
     */
    public function create_activity(array $record): stdClass {
        global $DB;

        $moduleid = (int)$record['moduleid'];
        $moment = (string)($record['moment'] ?? 'explore');
        $order = (int)($record['sortorder'] ?? ($DB->count_records('local_crea_activity', ['moduleid' => $moduleid,
            'moment' => $moment]) + 1));
        $now = time();
        $row = (object)[
            'moduleid' => $moduleid,
            'uuid' => \core\uuid::generate(),
            'moment' => $moment,
            'modkind' => (string)($record['modkind'] ?? ($moment === 'explore' ? 'lesson' : 'forum')),
            'title' => (string)$record['title'],
            'intention' => (string)($record['intention'] ?? 'Intención ficticia.'),
            'hours' => (int)round((float)($record['hours'] ?? 1) * 100),
            'orientation' => $record['orientation'] ?? null,
            'modality' => isset($record['modality']) && $record['modality'] !== '' ? (string)$record['modality'] : null,
            'evaluative' => (string)($record['evaluative'] ?? 'none'),
            'criteria' => isset($record['criteria']) && $record['criteria'] !== '' ? (string)$record['criteria'] : null,
            'sortorder' => $order,
            'status' => 'active',
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = $DB->insert_record('local_crea_activity', $row);
        // The contribution to the essential objective of the module, in percentage points (S13), and to the
        // transversal objectives t1, t2 of the adopted source (S14).
        $weights = ['weight' => (string)$DB->get_field('local_crea_module', 'objectiveuuid', ['id' => $moduleid]),
            'ot1' => 't1', 'ot2' => 't2'];
        foreach ($weights as $key => $objective) {
            if (!empty($record[$key])) {
                $DB->insert_record('local_crea_contribution', (object)['activityid' => $row->id,
                    'objectiveuuid' => $objective, 'weight' => (int)round((float)$record[$key] * 100),
                    'timecreated' => $now, 'timemodified' => $now]);
            }
        }
        return $row;
    }

    /**
     * Create a page of a lesson (S12).
     *
     * @param array $record activityid, title; intention, theme, sortorder.
     * @return stdClass
     */
    public function create_page(array $record): stdClass {
        global $DB;

        $activityid = (int)$record['activityid'];
        $now = time();
        $row = (object)[
            'activityid' => $activityid,
            'uuid' => \core\uuid::generate(),
            'title' => (string)$record['title'],
            'intention' => (string)($record['intention'] ?? 'Intención ficticia.'),
            'theme' => isset($record['theme']) && $record['theme'] !== '' ? (string)$record['theme'] : null,
            'sortorder' => (int)($record['sortorder']
                ?? ($DB->count_records('local_crea_page', ['activityid' => $activityid]) + 1)),
            'status' => 'active',
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = $DB->insert_record('local_crea_page', $row);
        return $row;
    }

    /**
     * Pages of the presentation of a project (S15): one key per page with its text, as the DI leaves them.
     *
     * @param array $record projectid; about, goals, route, support, commitments (text; empty or absent = pending).
     * @return stdClass The component.
     */
    public function create_presentation(array $record): stdClass {
        global $DB;
        $data = [];
        foreach (\local_crea\local\design\transversal_service::PAGES as $page) {
            if (isset($record[$page]) && trim((string)$record[$page]) !== '') {
                $data[$page] = (string)$record[$page];
            }
        }
        ksort($data);
        $now = time();
        $row = (object)['projectid' => (int)$record['projectid'], 'uuid' => \core\uuid::generate(), 'kind' => 'presentation',
            'content' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'version' => 0,
            'timecreated' => $now, 'timemodified' => $now];
        $row->id = (int)$DB->insert_record('local_crea_component', $row);
        return $row;
    }

    /**
     * General resource of a project (S15): a need without module; with moduleid, a need of a module (S16).
     *
     * @param array $record projectid, title; intention, typology, origin, placement, moduleid, characterization.
     * @return stdClass
     */
    public function create_need(array $record): stdClass {
        global $DB;
        $now = time();
        $origin = (string)($record['origin'] ?? 'own');
        $row = (object)['projectid' => (int)$record['projectid'], 'uuid' => \core\uuid::generate(),
            'moduleid' => !empty($record['moduleid']) ? (int)$record['moduleid'] : null,
            'characterization' => isset($record['characterization']) ? (string)$record['characterization'] : null,
            'activityid' => null, 'title' => (string)$record['title'],
            'intention' => (string)($record['intention'] ?? 'Propósito ficticio.'),
            'typology' => (string)($record['typology'] ?? 'video'), 'origin' => $origin,
            'placement' => (string)($record['placement'] ?? 'presentation'),
            'status' => $origin === 'own' ? 'projected' : 'toverify', 'timecreated' => $now, 'timemodified' => $now];
        $row->id = (int)$DB->insert_record('local_crea_need', $row);
        return $row;
    }

    /**
     * A fictitious observation of a module (S17), as a reviewer would register it (without its act).
     *
     * @param array $record moduleid, authorid, category, statement, severity (blocking), status (open), evidence.
     * @return stdClass
     */
    public function create_observation(array $record): stdClass {
        global $DB;
        $now = time();
        $module = $DB->get_record('local_crea_module', ['id' => $record['moduleid']], '*', MUST_EXIST);
        $category = (string)$record['category'];
        $disc = $category === 'disc';
        $holder = function (string $func) use ($DB, $module): ?int {
            $id = $DB->get_field_select(
                'local_crea_assignment',
                'userid',
                'projectid = ? AND func = ? AND timeend = 0',
                [$module->projectid, $func],
                IGNORE_MULTIPLE
            );
            return $id ? (int)$id : null;
        };
        $row = (object)['projectid' => (int)$module->projectid, 'uuid' => \core\uuid::generate(),
            'obsnumber' => (int)$DB->get_field_sql(
                'SELECT MAX(obsnumber) FROM {local_crea_observation} WHERE projectid = ?',
                [$module->projectid]
            ) + 1,
            'objecttype' => 'module', 'objectid' => (int)$module->id, 'itemtype' => null, 'itemuuid' => null,
            'version' => max(1, (int)$module->version), 'versionid' => null, 'category' => $category,
            'severity' => (string)($record['severity'] ?? 'blocking'), 'statement' => (string)$record['statement'],
            'evidence' => isset($record['evidence']) ? (string)$record['evidence'] : null,
            'authorid' => (int)$record['authorid'], 'responsibleid' => $holder('di'),
            'reviewerid' => $holder($disc ? 'expert' : 'supervisor'), 'status' => (string)($record['status'] ?? 'open'),
            'returnactid' => null, 'timecreated' => $now, 'timemodified' => $now];
        $row->id = (int)$DB->insert_record('local_crea_observation', $row);
        return $row;
    }

    /**
     * A pending item of a person, without the act that would open it (S19): for the inbox of P2.
     *
     * @param array $record projectid, responsibleid, action, object; optional kind, func, objecttype, objectversion,
     *        duedate, severity, status (open, resolved, void), timeread, closecause.
     * @return stdClass
     */
    public function create_pending(array $record): stdClass {
        global $DB;
        $now = time();
        $kinds = ['validate_disc' => 'review', 'validate_ped' => 'review', 'attend_return' => 'review',
            'attend_obs' => 'observation', 'verify_obs' => 'observation', 'decide' => 'decision',
            'confirm_general' => 'date', 'confirm_operational' => 'date', 'start' => 'start'];
        $funcs = ['validate_disc' => 'expert', 'validate_ped' => 'supervisor', 'decide' => 'supervisor',
            'confirm_general' => 'supervisor', 'verify_obs' => 'expert'];
        $action = (string)$record['action'];
        $status = (string)($record['status'] ?? 'open');
        $row = (object)['projectid' => (int)$record['projectid'],
            'kind' => (string)($record['kind'] ?? $kinds[$action] ?? 'review'),
            'action' => $action, 'objecttype' => (string)($record['objecttype'] ?? 'module'), 'objectid' => 0,
            'objectversion' => (int)($record['objectversion'] ?? 1), 'objectlabel' => (string)$record['object'],
            'func' => (string)($record['func'] ?? $funcs[$action] ?? 'di'), 'responsibleid' => (int)$record['responsibleid'],
            'actid' => 0, 'creatorid' => (int)$record['responsibleid'], 'duedate' => (int)($record['duedate'] ?? 0),
            'severity' => (string)($record['severity'] ?? ''), 'detail' => '{}', 'url' => '', 'status' => $status,
            'closecause' => $status === 'open' ? null : (string)($record['closecause'] ?? 'acted'),
            'timeread' => (int)($record['timeread'] ?? 0), 'timeresolved' => $status === 'open' ? 0 : $now,
            'timecreated' => $now, 'timemodified' => $now];
        $row->id = (int)$DB->insert_record('local_crea_pending', $row);
        return $row;
    }

    /**
     * An essential objective of the adopted source that no module takes yet (S18): the curricular support of a new
     * module in a change of structure, as a new curricular version would bring it.
     *
     * @param array $record projectid, statement; optional hours (whole hours), cognitive.
     * @return stdClass The objective.
     */
    public function create_objective(array $record): stdClass {
        global $DB;

        $projectid = (int)$record['projectid'];
        $curricular = $this->adopted_source($projectid);
        $k = $DB->count_records('local_crea_objective', ['curricularid' => $curricular->id, 'essential' => 1]) + 1;
        $row = (object)['curricularid' => $curricular->id, 'uuid' => \core\uuid::generate(), 'essential' => 1,
            'statement' => (string)$record['statement'], 'title' => (string)$record['statement'],
            'hours' => isset($record['hours']) && $record['hours'] !== '' ? (int)$record['hours'] : null,
            'cognitive' => $record['cognitive'] ?? null, 'sortorder' => $k, 'provenance' => 'transcribed'];
        $row->id = (int)$DB->insert_record('local_crea_objective', $row);
        return $row;
    }

    /**
     * A change of structure of a project (S18) made through the service, as its people would make it: the assigned DI
     * proposes to swap the first two modules; the designated supervisor authorises it; the DI applies it and checks
     * the associations, as far as the status asked.
     *
     * @param array $record projectid; optional status (pending, authorized, applied, checked; pending by default).
     * @return stdClass The request.
     */
    public function create_structure_request(array $record): stdClass {
        global $DB, $USER;

        $projectid = (int)$record['projectid'];
        $status = (string)($record['status'] ?? 'pending');
        $holder = fn(string $func) => \core_user::get_user((int)$DB->get_field_select(
            'local_crea_assignment',
            'userid',
            'projectid = ? AND func = ? AND timeend = 0',
            [$projectid, $func],
            IGNORE_MULTIPLE
        ), '*', MUST_EXIST);
        $previous = $USER;
        $rev = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]);
        try {
            \core\session\manager::set_user($holder('di'));
            $rows = [];
            foreach (\local_crea\local\design\module_service::modules($projectid) as $i => $module) {
                $rows[] = ['origin' => (string)$module->uuid, 'title' => (string)$module->title, 'hours' => (int)$module->hours,
                    'position' => $i === 0 ? 2 : ($i === 1 ? 1 : $i + 1), 'retire' => false];
            }
            $st = \local_crea\local\structure\structure_service::class;
            $request = $st::propose(
                $projectid,
                $rev(),
                $rows,
                'Motivo ficticio.',
                'Inventario ficticio.',
                'Sin impacto en compromisos (ficticio).'
            );
            if ($status !== 'pending') {
                \core\session\manager::set_user($holder('supervisor'));
                $request = $st::decide($projectid, $rev(), (int)$request->id, true, 'Autorizada (ficticia).');
            }
            if ($status === 'applied' || $status === 'checked') {
                \core\session\manager::set_user($holder('di'));
                $request = $st::apply($projectid, $rev(), (int)$request->id, 'Constancia ficticia.');
            }
            if ($status === 'checked') {
                $request = $st::check($projectid, $rev(), (int)$request->id, 'Comprobación ficticia.');
            }
        } finally {
            \core\session\manager::set_user($previous);
        }
        return $request;
    }
}
