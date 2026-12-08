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

namespace local_crea\local\validation;

use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\design\activity_service;
use local_crea\local\design\evaluation_service;
use local_crea\local\design\module_service;
use local_crea\local\design\transversal_service;
use local_crea\local\evidence\act_log;
use local_crea\local\evidence\canonical_json;
use local_crea\local\evidence\snapshot;
use local_crea\local\project\project_guard;

/**
 * Presenting and validating the design by version (RF-C03-007, HU-C03-007, UI-C03-004, P6).
 *
 * The DI presents a module: its complete proposal is fixed as a canonical copy with a SHA-256 fingerprint
 * (DT-2) and the expert and the designated supervisor decide on that copy, each with their own function
 * (RN-003, RN-006). A component of the transversal design (presentation, assessment system, guide) and each
 * general resource have no presentation in P6: the first conformity on a content fixes its copy (S16-2).
 *
 * Whether a conformity is current is calculated, never stored (T1): it is on the last version of its
 * object, the object has not changed since, and nothing was returned after it. With both conformities
 * current and no block, the version is approved by rule in the same transaction as the second conformity,
 * and the characterised needs it includes are authorised keeping their identity. There is no third
 * approval (P6). Reading, opening or letting a date pass never approves (RN-012).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class validation_service {
    /** @var string[] Role of a conformity => action of the access policy. */
    public const ROLES = ['disc' => 'validate_discipline', 'ped' => 'validate_pedagogy'];

    /** @var string[] Components validated by version (P5, P6). */
    public const COMPONENTS = ['presentation', 'evaluation', 'guide'];

    /** @var string[] Consistency checks of a module before presenting it (P6 consist). */
    public const CHECKS = ['hours', 'moments', 'pages', 'specs', 'needs', 'blocks'];

    /** @var string[] Change classes the DI declares when editing a module that has a copy (P6 KINDS). */
    public const KINDS = ['editorial', 'didactic', 'evaluative', 'tutoring'];

    /** @var string[] Change classes that keep the disciplinary conformity when presenting again (P6, S17-3). */
    public const KEEP_DISC = ['tutoring', 'evaluative'];

    /** @var string[] Edits of a module => the change class they imply when nobody declared another (S17-3). */
    public const EDIT_ACTS = ['fix_module' => 'didactic', 'add_activity' => 'didactic', 'edit_activity' => 'didactic',
        'add_page' => 'didactic', 'edit_page' => 'didactic', 'edit_orientation' => 'tutoring',
        'edit_contributions' => 'evaluative', 'restructure' => 'structure'];

    /** @var array[] Fields of the content of a module that an editorial change may touch: only wording (S17-7). */
    public const WORDING = ['activity' => ['title', 'intention', 'orientation'], 'page' => ['title', 'intention']];

    /** @var array[] Fields a change of tutoring may touch (P6, S17-7). */
    public const TUTORING = ['activity' => ['orientation'], 'page' => []];

    /** @var array[] Fields a change of tutoring or evaluative may touch; anything else is didactic (P6, S17-7). */
    public const KEEP_FIELDS = ['activity' => ['orientation', 'criteria', 'modality', 'evaluative', 'contributions'],
        'page' => []];

    /** @var int Decisions the project list shows; older ones stay in the acts. */
    public const DECISIONS_PAGE = 100;

    /**
     * The content a module version fixes (T1 step 1): its own data, its activities with pages and
     * contributions, the needs it includes and the source and template it depends on. Nothing that only
     * the approval changes (the status of a need) enters it, so approving never makes a copy obsolete.
     *
     * @param \stdClass $module Row of local_crea_module.
     * @return array
     */
    public static function module_content(\stdClass $module): array {
        global $DB;

        // Three queries for the whole module, whatever its size (volume, S20-4); the same order and values as
        // activity_service::activities(), pages() and contributions(), so the copy and its fingerprint do not change.
        $rows = $DB->get_records(
            'local_crea_activity',
            ['moduleid' => (int)$module->id, 'status' => 'active'],
            'sortorder ASC, id ASC'
        );
        $bymoment = [];
        foreach ($rows as $a) {
            $bymoment[(string)$a->moment][] = $a;
        }
        $pagesof = [];
        $weightsof = [];
        if ($rows) {
            [$in, $params] = $DB->get_in_or_equal(array_keys($rows), SQL_PARAMS_NAMED);
            foreach (
                $DB->get_records_select(
                    'local_crea_page',
                    "activityid {$in} AND status = 'active'",
                    $params,
                    'sortorder ASC, id ASC'
                ) as $page
            ) {
                $pagesof[(int)$page->activityid][] = $page;
            }
            foreach (
                $DB->get_records_select(
                    'local_crea_contribution',
                    "activityid {$in}",
                    $params,
                    'id ASC',
                    'id, activityid, objectiveuuid, weight'
                ) as $c
            ) {
                $weightsof[(int)$c->activityid][(string)$c->objectiveuuid] = (int)$c->weight;
            }
        }
        $activities = [];
        foreach (activity_service::MOMENTS as $moment) {
            foreach ($bymoment[$moment] ?? [] as $a) {
                $contributions = $weightsof[(int)$a->id] ?? [];
                ksort($contributions);
                $pages = [];
                foreach ($pagesof[(int)$a->id] ?? [] as $page) {
                    $pages[] = ['uuid' => $page->uuid, 'title' => (string)$page->title, 'intention' => (string)$page->intention,
                        'theme' => (string)$page->theme];
                }
                $activities[] = ['uuid' => $a->uuid, 'moment' => $a->moment, 'modkind' => (string)$a->modkind,
                    'title' => (string)$a->title, 'intention' => (string)$a->intention, 'hours' => (int)$a->hours,
                    'orientation' => (string)$a->orientation, 'modality' => (string)$a->modality,
                    'evaluative' => (string)$a->evaluative, 'criteria' => (string)$a->criteria, 'pages' => $pages,
                    'contributions' => $contributions];
            }
        }
        $uuids = [];
        foreach ($activities as $a) {
            $uuids[] = $a['uuid'];
        }
        return [
            // The position is part of the module: a change of structure that moves it asks for a new review (S18-4).
            'module' => ['uuid' => $module->uuid, 'objective' => (string)$module->objectiveuuid,
                'position' => (int)$module->sortorder, 'title' => (string)$module->title, 'typology' => (string)$module->typology,
                'hours' => $module->hours !== null ? (int)$module->hours : null],
            'activities' => $activities,
            'needs' => array_map(fn($n) => self::need_data($n, $uuids), self::module_needs((int)$module->id)),
            // Only what the module depends on: its own objective in the adopted source and the template that
            // governs it. Another objective of a new source, or a template adopted only for the presentation or
            // the guide, leaves its copy current (S10-3, S10-5; Codex S16–S18 H3).
            'source' => self::objective_data((int)$module->projectid, (string)$module->objectiveuuid),
            'template' => self::template_data((int)$module->projectid, 'all'),
        ];
    }

    /**
     * The objective of the adopted source a copy depends on, as the source states it (Codex S16–S18 H2/H3): its
     * statement, title, cognitive level, hours and themes. Null when the adopted source no longer has it.
     *
     * @param int $projectid
     * @param string $uuid
     * @return array|null
     */
    public static function objective_data(int $projectid, string $uuid): ?array {
        global $DB;

        $adopted = cur::adopted($projectid);
        $objective = $adopted ? $DB->get_record('local_crea_objective', ['curricularid' => $adopted->id, 'uuid' => $uuid])
            : false;
        if (!$objective) {
            return null;
        }
        return ['uuid' => $uuid, 'essential' => (bool)$objective->essential, 'statement' => (string)$objective->statement,
            'title' => (string)$objective->title, 'cognitive' => (string)$objective->cognitive,
            'hours' => $objective->hours !== null ? (int)$objective->hours : null,
            'themes' => $objective->themes ? (array)json_decode((string)$objective->themes, true) : []];
    }

    /**
     * The template version that governs a part of the project (Codex S16–S18 H2/H3): the last one adopted with
     * a scope that covers it (`all`, or the scope of the component), or the one fixed with the source.
     *
     * @param int $projectid
     * @param string $scope presentation, guide or all.
     * @return array|null id, family and version of the template.
     */
    public static function template_data(int $projectid, string $scope): ?array {
        global $DB;

        $acts = $DB->get_records(
            'local_crea_act',
            ['projectid' => $projectid, 'objecttype' => 'template', 'action' => 'adopt_template'],
            'id DESC'
        );
        $id = 0;
        foreach ($acts as $act) {
            $payload = json_decode((string)$act->payload, true) ?: [];
            $covers = (string)($payload['scope'] ?? 'all');
            if ($covers === 'all' || $covers === $scope) {
                $id = (int)($payload['after'] ?? $act->objectid);
                break;
            }
        }
        if (!$id) {
            $id = (int)$DB->get_field('local_crea_project', 'templateid', ['id' => $projectid]);
        }
        $template = $id ? $DB->get_record('local_crea_template', ['id' => $id], 'id, familyidnumber, version') : false;
        return $template ? ['id' => (int)$template->id, 'family' => (string)$template->familyidnumber,
            'version' => (int)$template->version] : null;
    }

    /**
     * The content a component version fixes: what the component itself shows, read from its origin (P5).
     * The presentation reads its pages, the route (titles and hours) and its resources; the assessment system
     * the matrix; the guide the orientations.
     *
     * @param int $projectid
     * @param string $kind One of {@see self::COMPONENTS}.
     * @return array
     */
    public static function component_content(int $projectid, string $kind): array {
        global $DB;

        $route = transversal_service::route(module_service::read($projectid));
        $content = ['component' => $kind];
        if ($kind === 'presentation') {
            $content['pages'] = transversal_service::pages($projectid);
            // The student sees the resources of use «Presentación del curso» with the pages (Codex S10–S15, question 4).
            $content['resources'] = array_map(
                fn($n) => [$n->uuid, (string)$n->title, (string)$n->typology],
                transversal_service::resources($projectid, 'presentation')
            );
            $content['template'] = self::template_data($projectid, 'presentation');
        } else if ($kind === 'guide') {
            $content['orientation'] = transversal_service::orientation($projectid);
            $content['template'] = self::template_data($projectid, 'guide');
        } else {
            // The matrix shows each objective with its statement: a new wording asks for a new review (H2).
            $content['objectives'] = array_map(
                fn($o) => ['uuid' => $o['uuid'], 'essential' => (bool)$o['essential'], 'statement' => (string)$o['statement']],
                evaluation_service::objectives($projectid)
            );
        }
        // The contributions of the whole project in one query (volume, S20-4), as activity_service::contributions()
        // gives them for each activity: weight by objective identity, in key order.
        $weightsof = [];
        if ($kind === 'evaluation') {
            $records = $DB->get_recordset_sql(
                "SELECT c.id, c.activityid, c.objectiveuuid, c.weight
                   FROM {local_crea_contribution} c
                   JOIN {local_crea_activity} a ON a.id = c.activityid
                   JOIN {local_crea_module} m ON m.id = a.moduleid
                  WHERE m.projectid = ?",
                [$projectid]
            );
            foreach ($records as $record) {
                $weightsof[(int)$record->activityid][(string)$record->objectiveuuid] = (int)$record->weight;
            }
            $records->close();
        }
        $content['route'] = [];
        foreach ($route as $entry) {
            $items = [];
            foreach ($entry['moments'] as $moment => $activities) {
                foreach ($activities as $a) {
                    if ($kind === 'presentation') {
                        $items[] = [$a->uuid, $moment, (string)$a->title, (int)$a->hours];
                    } else if ($kind === 'guide') {
                        $items[] = [$a->uuid, $moment, (string)$a->title, (string)$a->orientation];
                    } else if ($moment !== 'explore') {
                        $weights = $weightsof[(int)$a->id] ?? [];
                        ksort($weights);
                        $items[] = [$a->uuid, $moment, (string)$a->title, (string)$a->evaluative, $weights];
                    }
                }
            }
            // The name of the module is shown in the presentation, the guide and the matrix (Codex S16–S18 H2).
            $content['route'][] = ['module' => $entry['module']['key'], 'title' => (string)$entry['module']['title'],
                'items' => $items];
        }
        return $content;
    }

    /**
     * The content a version of a general resource fixes (S16-3).
     *
     * @param \stdClass $need Row of local_crea_need.
     * @return array
     */
    public static function need_content(\stdClass $need): array {
        return self::need_data($need) + ['placement' => (string)$need->placement];
    }

    /**
     * Fields of a need that a copy fixes: never its status, which the approval changes.
     *
     * @param \stdClass $need
     * @param string[] $activities UUIDs of the activities of its module.
     * @return array
     */
    private static function need_data(\stdClass $need, array $activities = []): array {
        global $DB;

        $data = ['uuid' => $need->uuid, 'title' => (string)$need->title, 'intention' => (string)$need->intention,
            'typology' => (string)$need->typology, 'origin' => (string)$need->origin,
            'characterization' => (string)$need->characterization];
        if ($need->moduleid !== null) {
            // The activity that uses it, by its stable identity and only if it is an activity of the same module
            // (Codex S16–S18 H4). Null when it is not tied to one.
            $uuid = !empty($need->activityid) ? (string)$DB->get_field('local_crea_activity', 'uuid', ['id' => $need->activityid,
                'moduleid' => $need->moduleid]) : '';
            $data['activity'] = $uuid !== '' && in_array($uuid, $activities, true) ? $uuid : null;
        }
        return $data;
    }

    /**
     * Needs of production of a module, in the order they were incorporated.
     *
     * @param int $moduleid
     * @return \stdClass[]
     */
    public static function module_needs(int $moduleid): array {
        global $DB;
        return array_values($DB->get_records('local_crea_need', ['moduleid' => $moduleid], 'timecreated, id'));
    }

    /**
     * Situation of a versioned object as P6 shows it, calculated from its versions and acts.
     *
     * @param string $objecttype module, component or need.
     * @param int $objectid 0 for a component that has no row yet.
     * @param array $content The content as it is now.
     * @return array version (current row or null), changed (the content differs from it), number (the version
     *         the content is or would be), status (none, presented, returned, approved or changed), conf (current
     *         conformities: role => act), previous (role => the last conformity that is no longer current).
     */
    public static function state(string $objecttype, int $objectid, array $content): array {
        global $DB;

        $sha = hash('sha256', canonical_json::encode($content));
        $version = $objectid > 0 ? snapshot::current($objecttype, $objectid) : null;
        $changed = !$version || !hash_equals((string)$version->sha256, $sha);
        // A fixed copy whose JSON no longer matches its fingerprint is damaged, not changed (Codex S16–S18 H1).
        $damaged = $version && !hash_equals((string)$version->sha256, hash('sha256', (string)$version->snapshot));
        $conf = [];
        $previous = [];
        if ($version) {
            $acts = $DB->get_records_sql(
                "SELECT a.*, v.version AS vnumber
                   FROM {local_crea_act} a
                   JOIN {local_crea_version} v ON v.id = a.objectid
                  WHERE a.objecttype = 'version' AND a.action IN ('conform', 'carry')
                    AND v.objecttype = :objecttype AND v.objectid = :objectid
               ORDER BY a.id DESC",
                ['objecttype' => $objecttype, 'objectid' => $objectid]
            );
            foreach ($acts as $act) {
                $current = !$changed && (int)$act->objectid === (int)$version->id;
                if ($current && !isset($conf[$act->result])) {
                    $conf[$act->result] = $act;
                } else if (!$current && !isset($previous[$act->result]) && !isset($conf[$act->result])) {
                    $previous[$act->result] = $act;
                }
            }
        }
        if (!$version) {
            $status = 'none';
        } else if ($changed) {
            $status = 'changed';
        } else {
            $status = in_array($version->status, ['approved', 'returned'], true) ? $version->status : 'presented';
        }
        // Always in the order of the roles: disciplinary, then pedagogical.
        $order = fn(array $acts) => array_filter(array_merge(array_intersect_key(
            array_fill_keys(array_keys(self::ROLES), null),
            $acts
        ), $acts));
        $conf = $order($conf);
        $previous = $order(array_diff_key($previous, $conf));
        return [
            'version' => $version,
            'sha256' => $sha,
            'changed' => $changed,
            'damaged' => $damaged,
            'number' => !$version ? 1 : ((int)$version->version + ($changed ? 1 : 0)),
            'status' => $status,
            'conf' => $conf,
            'previous' => $previous,
        ];
    }

    /**
     * Situation of a module.
     *
     * @param \stdClass $module
     * @return array See {@see self::state()}.
     */
    public static function module_state(\stdClass $module): array {
        return self::state('module', (int)$module->id, self::module_content($module));
    }

    /**
     * Situation of a component of the transversal design.
     *
     * @param int $projectid
     * @param string $kind
     * @return array See {@see self::state()}.
     */
    public static function component_state(int $projectid, string $kind): array {
        return self::state('component', self::component_id($projectid, $kind), self::component_content($projectid, $kind));
    }

    /**
     * Situation of a general resource.
     *
     * @param \stdClass $need
     * @return array See {@see self::state()}.
     */
    public static function need_state(\stdClass $need): array {
        return self::state('need', (int)$need->id, self::need_content($need));
    }

    /**
     * Consistency of a module before presenting it (P6 consist, RF-C03-007): the route adds up to the hours of
     * the module, the three moments are specified, each lesson has pages, every activity has title, intention
     * and orientation, the needs are characterised and no blocking observation is open (observations arrive
     * with S17).
     *
     * @param \stdClass $module
     * @return array[] One per check of {@see self::CHECKS}: code, ok, detail (what is missing, or '').
     */
    public static function consistency(\stdClass $module): array {
        $route = activity_service::route((int)$module->id);
        $sum = array_sum($route);
        $items = [];
        $items[] = ['code' => 'hours', 'ok' => $module->hours !== null && $sum === (int)$module->hours,
            'a' => ['sum' => $sum, 'hours' => $module->hours !== null ? (int)$module->hours : null], 'detail' => []];
        $missing = [];
        $nopages = [];
        $incomplete = [];
        $lessons = 0;
        foreach (activity_service::MOMENTS as $moment) {
            $activities = activity_service::activities((int)$module->id, $moment);
            if (!$activities) {
                $missing[] = $moment;
            }
            foreach ($activities as $a) {
                if ($moment === 'explore') {
                    $lessons++;
                    if (!activity_service::pages((int)$a->id)) {
                        $nopages[] = (string)$a->title;
                    }
                }
                if (trim((string)$a->title) === '' || trim((string)$a->intention) === '' || trim((string)$a->orientation) === '') {
                    $incomplete[] = [$moment, (string)$a->title];
                }
            }
        }
        $items[] = ['code' => 'moments', 'ok' => !$missing, 'detail' => $missing];
        $items[] = ['code' => 'pages', 'ok' => $lessons > 0 && !$nopages, 'detail' => $nopages, 'a' => ['lessons' => $lessons]];
        $items[] = ['code' => 'specs', 'ok' => !$incomplete, 'detail' => $incomplete];
        $uncharacterised = [];
        foreach (self::module_needs((int)$module->id) as $need) {
            if ($need->origin === 'own' && trim((string)$need->characterization) === '') {
                $uncharacterised[] = (string)$need->title;
            }
        }
        $items[] = ['code' => 'needs', 'ok' => !$uncharacterised, 'detail' => $uncharacterised];
        // Only the open ones keep the DI from presenting: an attended one waits for its verification (P6 consist).
        $blocks = observation_service::blocks('module', (int)$module->id, true);
        $items[] = ['code' => 'blocks', 'ok' => !$blocks, 'detail' => $blocks];
        return $items;
    }

    /**
     * Local blocks of an object (RN-011): its blocking observations that are not verified (S17).
     *
     * @param string $objecttype
     * @param int $objectid
     * @return string[] Codes of the blocks.
     */
    public static function blocks(string $objecttype, int $objectid): array {
        return observation_service::blocks($objecttype, $objectid);
    }

    /**
     * The DI presents the current proposal of a module (RF-C03-007, PA-C03-007A): only a consistent one, and
     * only if it changed since the last copy. The copy, the act «present» and the new version are written
     * in one transaction; the version it replaces stays as an antecedent with its decisions.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $moduleuuid
     * @return \stdClass The new version.
     */
    public static function present_module(int $projectid, int $expectedrevision, string $moduleuuid): \stdClass {
        return project_guard::write(
            'present',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($moduleuuid) {
                global $DB;

                $module = self::module((int)$project->id, $moduleuuid);
                foreach (self::consistency($module) as $item) {
                    if (!$item['ok']) {
                        throw new rule_exception('presentinconsistent');
                    }
                }
                $state = self::module_state($module);
                if (!$state['changed']) {
                    throw new rule_exception($state['status'] === 'approved' ? 'presentapproved' : 'presentunchanged');
                }
                $previous = $state['version'];
                $content = self::module_content($module);
                $class = self::change_class($module, $previous);
                if (in_array($class, self::KEEP_DISC, true)) {
                    // The declared class is checked against what really changed since the copy (S17-7).
                    $before = snapshot::content($previous);
                    if (!self::only_changed($before, $content, self::KEEP_FIELDS)) {
                        $class = 'didactic';
                    } else if ($class === 'tutoring' && !self::only_changed($before, $content, self::TUTORING)) {
                        $class = 'evaluative';
                    }
                }
                $version = snapshot::present($grant, 'module', (int)$module->id, $content, $class);
                $DB->set_field('local_crea_module', 'version', (int)$version->version, ['id' => $module->id]);
                // A change of tutoring or evaluative keeps the disciplinary conformity of the copy it replaces (P6, S17-3).
                $disc = $state['previous']['disc'] ?? null;
                if ($previous && in_array($class, self::KEEP_DISC, true) && $disc && (int)$disc->objectid === (int)$previous->id) {
                    self::carry($grant, $version, 'disc', $disc, $class);
                }
                return $version;
            }
        );
    }

    /**
     * The expert (disc) or the designated supervisor (ped) gives the conformity on the copy of a module they
     * had open (RF-C03-007). Refused without a presentation, on a superseded or changed copy, twice for the
     * same role and version, or with a block pending (PA-C03-007B). The second current conformity approves the
     * version by rule in the same transaction.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $versionid Version the validator had open.
     * @param string $role disc or ped.
     * @param string $note Optional note.
     * @return array version (row after the act) and approved (array from {@see self::approve()} or null).
     */
    public static function conform_module(
        int $projectid,
        int $expectedrevision,
        int $versionid,
        string $role,
        string $note = ''
    ): array {
        $action = self::action($role);
        return self::alerting($projectid, fn() => project_guard::write(
            $action,
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($versionid, $role, $note) {
                global $DB;

                $version = snapshot::require_current($grant, $versionid);
                if ($version->objecttype !== 'module') {
                    throw new \local_crea\local\access\access_denied();
                }
                $module = $DB->get_record('local_crea_module', ['id' => $version->objectid, 'projectid' => $project->id,
                    'status' => 'active']);
                if (!$module) {
                    throw new \local_crea\local\access\access_denied();
                }
                $state = self::module_state($module);
                self::check_decidable($state, $role, self::blocks('module', (int)$module->id));
                return self::conform($grant, $version, $role, $note, ['module' => $module->uuid]);
            }
        ));
    }

    /**
     * The expert or the designated supervisor gives the conformity on a component of the transversal design
     * (P5, P6 trans_validation). The component must be complete (PA-C03-005B) and its matrix consistent
     * (PA-C03-004B). The first conformity on a content fixes its copy (S16-2).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $kind One of {@see self::COMPONENTS}.
     * @param string $role disc or ped.
     * @param string $note
     * @return array version and approved.
     */
    public static function conform_component(
        int $projectid,
        int $expectedrevision,
        string $kind,
        string $role,
        string $note = ''
    ): array {
        if (!in_array($kind, self::COMPONENTS, true)) {
            throw new rule_exception('componentunknown');
        }
        $action = self::action($role);
        return self::alerting($projectid, fn() => project_guard::write(
            $action,
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($kind, $role, $note) {
                global $DB;

                $projectid = (int)$project->id;
                if (self::component_missing($projectid, $kind)) {
                    throw new rule_exception('componentincomplete');
                }
                $id = self::component_id($projectid, $kind);
                if (!$id) {
                    // The assessment system has no own text: its identity is created with its first copy.
                    $now = time();
                    $id = (int)$DB->insert_record('local_crea_component', (object)['projectid' => $projectid,
                        'uuid' => \core\uuid::generate(), 'kind' => $kind, 'content' => null, 'version' => 0,
                        'timecreated' => $now, 'timemodified' => $now]);
                }
                $content = self::component_content($projectid, $kind);
                $state = self::state('component', $id, $content);
                self::check_fixable($state, $role, self::blocks('component', $id));
                $version = $state['changed'] ? snapshot::present($grant, 'component', $id, $content) : $state['version'];
                if ($state['changed']) {
                    $DB->set_field('local_crea_component', 'version', (int)$version->version, ['id' => $id]);
                }
                return self::conform($grant, $version, $role, $note, ['component' => $kind]);
            }
        ));
    }

    /**
     * The expert or the designated supervisor gives the conformity on one general resource (P6 trans_gen).
     * With both, it is ready for its authorisation in Production (C04): nothing is authorised here.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $needuuid
     * @param string $role
     * @param string $note
     * @return array version and approved.
     */
    public static function conform_need(
        int $projectid,
        int $expectedrevision,
        string $needuuid,
        string $role,
        string $note = ''
    ): array {
        $action = self::action($role);
        return self::alerting($projectid, fn() => project_guard::write(
            $action,
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($needuuid, $role, $note) {
                global $DB;

                $need = $DB->get_record('local_crea_need', ['uuid' => $needuuid, 'projectid' => $project->id]);
                if (!$need || $need->moduleid !== null) {
                    throw new \local_crea\local\access\access_denied();
                }
                $content = self::need_content($need);
                $state = self::state('need', (int)$need->id, $content);
                self::check_fixable($state, $role, self::blocks('need', (int)$need->id));
                $version = $state['changed'] ? snapshot::present($grant, 'need', (int)$need->id, $content) : $state['version'];
                return self::conform($grant, $version, $role, $note, ['need' => $need->uuid]);
            }
        ));
    }

    /**
     * The expert or the designated supervisor returns the copy of a module with an observation (P6 decide_form,
     * RF-C03-007, RN-028). Returning never edits the design: the DI attends the observation. The version is
     * marked returned; a blocking observation is a local block of the module until it is verified. A conformity
     * the other reviewer already gave on the same copy stays current (P6, S17-3).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $versionid Version the reviewer had open.
     * @param string $role disc or ped.
     * @param string $target Encoded target inside the module (see observation_service::resolve()).
     * @param array $observation category, severity, statement, evidence.
     * @param string $note Optional note of the decision.
     * @return array version and observation.
     */
    public static function return_module(
        int $projectid,
        int $expectedrevision,
        int $versionid,
        string $role,
        string $target,
        array $observation,
        string $note = ''
    ): array {
        $action = self::action($role);
        return self::alerting($projectid, fn() => project_guard::write(
            $action,
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($versionid, $role, $target, $observation, $note) {
                global $DB;

                $version = snapshot::require_current($grant, $versionid);
                $module = $version->objecttype === 'module' ? $DB->get_record('local_crea_module', ['id' => $version->objectid,
                    'projectid' => $project->id, 'status' => 'active']) : false;
                if (!$module) {
                    throw new \local_crea\local\access\access_denied();
                }
                self::check_decidable(self::module_state($module), $role, self::blocks('module', (int)$module->id));
                self::intact($version);
                if (observation_service::role((string)($observation['category'] ?? '')) !== $role) {
                    throw new rule_exception('obscategory');
                }
                $resolved = observation_service::resolve((int)$project->id, $target);
                if ($resolved['objecttype'] !== 'module' || (int)$resolved['objectid'] !== (int)$module->id) {
                    // The observation of a return is about the module returned or one of its activities or pages.
                    throw new rule_exception('obstarget');
                }
                $note = trim(clean_param($note, PARAM_TEXT));
                if (\core_text::strlen($note) > 2000) {
                    throw new rule_exception('notetoolong');
                }
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'version',
                    'objectid' => (int)$version->id,
                    'objectversion' => (int)$version->version,
                    'action' => 'return',
                    'result' => $role,
                    'reason' => $note,
                    'payload' => ['module' => $module->uuid, 'type' => 'module', 'sha256' => $version->sha256],
                ]);
                $obs = observation_service::record($grant, $project, $resolved, $observation, $actid);
                $DB->set_field('local_crea_version', 'status', 'returned', ['id' => $version->id]);
                return ['version' => $DB->get_record('local_crea_version', ['id' => $version->id], '*', MUST_EXIST),
                    'observation' => $obs, 'actid' => $actid];
            }
        ));
    }

    /**
     * Change record of an edit of a module that already has a copy (P6 change_record, RF-C03-008). Called by the
     * design services inside their guarded write, after the edit and its act. The DI declares the class and the
     * reason; the class must match what changed ($allowed). An editorial change (only wording) is possible only
     * while the content is still the one of the copy: it fixes a new version at once and carries the current
     * conformities with acts «carry» (T1). Any other class waits for the next presentation (S17-3).
     *
     * @param grant $grant Grant of the edit (edit_design).
     * @param \stdClass $module Row of the module.
     * @param array $before State of the module before the edit ({@see self::module_state()}).
     * @param int $editact The act of the edit.
     * @param array $change class and reason, as the DI gave them (empty when the module has no copy).
     * @param string[] $allowed Classes compatible with what changed.
     * @return \stdClass|null The editorial version, if one was fixed.
     */
    public static function after_edit(
        grant $grant,
        \stdClass $module,
        array $before,
        int $editact,
        array $change,
        array $allowed
    ): ?\stdClass {
        global $DB;

        if (!$before['version']) {
            return null;
        }
        $class = (string)($change['class'] ?? '');
        $reason = trim(clean_param((string)($change['reason'] ?? ''), PARAM_TEXT));
        if ($class === '') {
            throw new rule_exception('changerequired');
        }
        if (!in_array($class, self::KINDS, true) || !in_array($class, $allowed, true)) {
            throw new rule_exception('changeclass');
        }
        if ($reason === '') {
            throw new rule_exception('changereason');
        }
        if (\core_text::strlen($reason) > 2000) {
            throw new rule_exception('notetoolong');
        }
        if ($class === 'editorial' && $before['changed']) {
            throw new rule_exception('changeeditorial');
        }
        act_log::record($grant->act_fields() + [
            'objecttype' => 'module',
            'objectid' => (int)$module->id,
            'objectversion' => (int)$before['number'],
            'action' => 'change',
            'result' => $class,
            'reason' => $reason,
            'payload' => ['module' => $module->uuid, 'act' => $editact],
        ]);
        if ($class !== 'editorial') {
            return null;
        }
        $previous = $before['version'];
        // Conformities are only carried from an intact copy (Codex S16–S18 H1).
        self::intact($previous);
        $content = self::module_content($module);
        if (!self::only_changed(snapshot::content($previous), $content, self::WORDING)) {
            // Editorial is only wording, checked on the content and not only on the fields the caller compared.
            throw new rule_exception('changeclass');
        }
        $version = snapshot::present($grant, 'module', (int)$module->id, $content, 'editorial');
        if (in_array($previous->status, ['approved', 'returned'], true)) {
            // The new copy keeps the situation of the one it replaces: approved, or returned with its observations.
            $DB->set_field('local_crea_version', 'status', $previous->status, ['id' => $version->id]);
        }
        $DB->set_field('local_crea_module', 'version', (int)$version->version, ['id' => $module->id]);
        foreach ($before['conf'] as $role => $act) {
            self::carry($grant, $version, $role, $act, 'editorial');
        }
        return $DB->get_record('local_crea_version', ['id' => $version->id], '*', MUST_EXIST);
    }

    /**
     * Classes the DI may declare for an edit, given the module state and what changed.
     *
     * @param array $state State of the module before the edit.
     * @param bool $wording Only wording changed (titles, intentions, orientations, criteria).
     * @param string[] $also Other classes compatible with the edit (tutoring, evaluative).
     * @return string[] Empty when the module has no copy and no record is asked.
     */
    public static function kinds(array $state, bool $wording, array $also = []): array {
        if (!$state['version']) {
            return [];
        }
        $kinds = ['didactic'];
        if ($wording && !$state['changed']) {
            $kinds[] = 'editorial';
        }
        return array_values(array_intersect(self::KINDS, array_merge($kinds, $also)));
    }

    /**
     * Whether two contents of a module differ only in the given fields of its activities and pages (S17-7).
     *
     * @param array $before Content of the copy (decoded from its canonical JSON).
     * @param array $after Content now.
     * @param array[] $fields activity => fields, page => fields.
     * @return bool
     */
    public static function only_changed(array $before, array $after, array $fields): bool {
        $after = json_decode(canonical_json::encode($after), true, 512, JSON_THROW_ON_ERROR);
        return canonical_json::encode(self::mask($before, $fields)) === canonical_json::encode(self::mask($after, $fields));
    }

    /**
     * A content of a module without the given fields of its activities and pages.
     *
     * @param array $content
     * @param array[] $fields
     * @return array
     */
    private static function mask(array $content, array $fields): array {
        foreach ($content['activities'] ?? [] as $i => $activity) {
            foreach ($fields['activity'] as $field) {
                unset($activity[$field]);
            }
            foreach ($activity['pages'] ?? [] as $j => $page) {
                foreach ($fields['page'] as $field) {
                    unset($page[$field]);
                }
                $activity['pages'][$j] = $page;
            }
            $content['activities'][$i] = $activity;
        }
        return $content;
    }

    /**
     * Change class of the version a presentation fixes: initial for the first one; for a later one, the class of
     * every edit since the copy, declared by the DI or implied by the edit. Only when all of them are of tutoring
     * or evaluative does the disciplinary conformity carry (P6, S17-3); any other change is didactic.
     *
     * @param \stdClass $module
     * @param \stdClass|null $previous The copy it replaces.
     * @return string
     */
    public static function change_class(\stdClass $module, ?\stdClass $previous): string {
        global $DB;

        if (!$previous) {
            return 'initial';
        }
        $acts = $DB->get_records_select(
            'local_crea_act',
            "objecttype = 'module' AND objectid = :id AND id > :after",
            ['id' => $module->id, 'after' => (int)$previous->actid],
            'id ASC'
        );
        $declared = [];
        foreach ($acts as $act) {
            if ($act->action === 'change') {
                $payload = json_decode((string)$act->payload, true) ?: [];
                $declared[(int)($payload['act'] ?? 0)] = (string)$act->result;
            }
        }
        $classes = [];
        foreach ($acts as $act) {
            if (isset(self::EDIT_ACTS[$act->action])) {
                $classes[] = $declared[(int)$act->id] ?? self::EDIT_ACTS[$act->action];
            }
        }
        $classes = array_unique($classes);
        if (in_array('structure', $classes, true) && !in_array('didactic', $classes, true)) {
            // A change of structure keeps no conformity: both functions review the moved module again (P6, S18-4).
            return 'structure';
        }
        if (!$classes || array_diff($classes, self::KEEP_DISC)) {
            return 'didactic';
        }
        return in_array('evaluative', $classes, true) ? 'evaluative' : 'tutoring';
    }

    /**
     * Carry a conformity to a new version (T1 «carry»): it cites both versions and the act carried.
     *
     * @param grant $grant
     * @param \stdClass $version New version.
     * @param string $role
     * @param \stdClass $act Conformity (conform or carry) on the version replaced.
     * @param string $class Change class that allows it.
     */
    private static function carry(grant $grant, \stdClass $version, string $role, \stdClass $act, string $class): void {
        // The conformity keeps its author through any chain of carries: the DI only carries it (Codex S16–S18 H5).
        $root = self::root($act);
        act_log::record($grant->act_fields() + [
            'objecttype' => 'version',
            'objectid' => (int)$version->id,
            'objectversion' => (int)$version->version,
            'action' => 'carry',
            'result' => $role,
            'reason' => (string)$act->reason,
            'payload' => ['from' => (int)$act->id, 'fromversion' => (int)$act->objectid, 'class' => $class,
                'by' => (int)$root->userid, 'root' => (int)$root->id, 'sha256' => $version->sha256],
        ]);
    }

    /**
     * Approve by rule when the last block of a current version is verified (T1): both conformities current and
     * no other block. Nothing happens otherwise, or when the version is already approved.
     *
     * @param grant $grant
     * @param \stdClass $version
     * @param int $lastact The verification just written.
     * @return array|null
     */
    public static function approve_if_ready(grant $grant, \stdClass $version, int $lastact): ?array {
        global $DB;
        $version = $DB->get_record('local_crea_version', ['id' => $version->id], '*', MUST_EXIST);
        if ($version->status === 'approved' || $version->status === 'superseded') {
            return null;
        }
        return self::approve($grant, $version, $lastact);
    }

    /**
     * Versions of an object, newest first, with the decisions on each one.
     *
     * @param string $objecttype
     * @param int $objectid
     * @return array[] version (row), file (row of the copy or null), decisions (acts conform and approve on it,
     *         oldest first; who presented or fixed it is the version's own presentedby and actid).
     */
    public static function versions(string $objecttype, int $objectid): array {
        global $DB;

        $versions = $DB->get_records(
            'local_crea_version',
            ['objecttype' => $objecttype, 'objectid' => $objectid],
            'version DESC'
        );
        if (!$versions) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal(array_keys($versions), SQL_PARAMS_NAMED);
        $acts = $DB->get_records_select('local_crea_act', "objecttype = 'version' AND objectid $in", $params, 'id ASC');
        $files = $DB->get_records_select(
            'local_crea_file',
            "objecttype = 'version' AND purpose = 'snapshot' AND objectid $in",
            $params,
            'id ASC'
        );
        $out = [];
        foreach ($versions as $version) {
            $decisions = array_values(array_filter($acts, fn($a) => (int)$a->objectid === (int)$version->id));
            $file = null;
            foreach ($files as $row) {
                if ((int)$row->objectid === (int)$version->id) {
                    $file = $row;
                }
            }
            $out[] = ['version' => $version, 'file' => $file, 'decisions' => $decisions];
        }
        return $out;
    }

    /**
     * Decisions of validation of a project, newest first (P6 decisions): presentations, conformities and
     * approvals by rule, each with its author, function, version and copy. Nothing is edited; a new decision
     * is added.
     *
     * @param int $projectid
     * @param int $limit
     * @return \stdClass[] Acts with `version` (row of local_crea_version).
     */
    public static function decisions(int $projectid, int $limit = self::DECISIONS_PAGE): array {
        global $DB;

        $rows = $DB->get_records_sql(
            "SELECT a.*, v.objecttype AS vtype, v.objectid AS vobject, v.version AS vnumber, v.sha256 AS vsha
               FROM {local_crea_act} a
               JOIN {local_crea_version} v ON v.projectid = a.projectid
                AND ((a.objecttype = 'version' AND v.id = a.objectid)
                     OR (a.action IN ('present', 'fix', 'carry') AND v.actid = a.id))
              WHERE a.projectid = :projectid AND a.action IN ('present', 'fix', 'carry', 'conform', 'return', 'approve')
           ORDER BY a.id DESC",
            ['projectid' => $projectid],
            0,
            $limit
        );
        return array_values($rows);
    }

    /**
     * Whether a component cannot be validated yet: what is missing in it (PA-C03-005B, PA-C03-006B) or the
     * differences of its matrix (PA-C03-004B).
     *
     * @param int $projectid
     * @param string $kind
     * @return bool
     */
    public static function component_missing(int $projectid, string $kind): bool {
        if ($kind === 'evaluation') {
            return (bool)evaluation_service::conformity_blockers($projectid);
        }
        return (bool)transversal_service::missing($projectid, $kind);
    }

    /**
     * Id of the row of a component, 0 while it has none.
     *
     * @param int $projectid
     * @param string $kind
     * @return int
     */
    public static function component_id(int $projectid, string $kind): int {
        global $DB;
        return (int)$DB->get_field('local_crea_component', 'id', ['projectid' => $projectid, 'kind' => $kind]);
    }

    /**
     * Name of the fixed copy as P6 shows it: CODE_M1_Diseno_v2, CODE_Presentacion_v1...
     *
     * @param string $code Code of the project.
     * @param string $object M1, Presentacion, Evaluacion, Guia or the start of the resource identity.
     * @param int $number
     * @return string
     */
    public static function copy_name(string $code, string $object, int $number): string {
        return clean_param($code . '_' . $object . '_v' . $number, PARAM_FILE);
    }

    /**
     * Refuse a decision on a module that cannot receive it (P6 decideGuard, PA-C03-007B).
     *
     * @param array $state
     * @param string $role
     * @param string[] $blocks
     */
    private static function check_decidable(array $state, string $role, array $blocks): void {
        if (!$state['version']) {
            throw new rule_exception('notpresented');
        }
        if ($state['changed']) {
            throw new rule_exception('versionsuperseded');
        }
        if ($state['damaged']) {
            throw new rule_exception('copydamaged', (object)['version' => (int)$state['version']->id]);
        }
        if ($state['status'] === 'approved') {
            throw new rule_exception('versionapproved');
        }
        if (isset($state['conf'][$role])) {
            throw new rule_exception('conformitygiven');
        }
        if ($blocks) {
            throw new rule_exception('blockpending');
        }
    }

    /**
     * Refuse a conformity on a component or a resource that cannot receive it.
     *
     * @param array $state
     * @param string $role
     * @param string[] $blocks
     */
    private static function check_fixable(array $state, string $role, array $blocks): void {
        if (!$state['changed'] && $state['damaged']) {
            throw new rule_exception('copydamaged', (object)['version' => (int)$state['version']->id]);
        }
        if (!$state['changed'] && isset($state['conf'][$role])) {
            throw new rule_exception('conformitygiven');
        }
        if ($blocks) {
            throw new rule_exception('blockpending');
        }
    }

    /**
     * Write the act «conform» on a version and approve it by rule when both conformities are current.
     *
     * @param grant $grant
     * @param \stdClass $version
     * @param string $role
     * @param string $note
     * @param array $object Identity of the object, for the payload.
     * @return array version and approved.
     */
    private static function conform(grant $grant, \stdClass $version, string $role, string $note, array $object): array {
        global $DB;

        $note = trim(clean_param($note, PARAM_TEXT));
        if (\core_text::strlen($note) > 2000) {
            throw new rule_exception('notetoolong');
        }
        self::intact($version);
        $actid = act_log::record($grant->act_fields() + [
            'objecttype' => 'version',
            'objectid' => (int)$version->id,
            'objectversion' => (int)$version->version,
            'action' => 'conform',
            'result' => $role,
            'reason' => $note,
            'payload' => $object + ['type' => $version->objecttype, 'sha256' => $version->sha256],
        ]);
        $approved = self::approve($grant, $version, $actid);
        return ['version' => $DB->get_record('local_crea_version', ['id' => $version->id], '*', MUST_EXIST),
            'approved' => $approved, 'actid' => $actid];
    }

    /**
     * Approval by rule (P6, T1): both conformities current on the version and no block. Written in the same
     * transaction as the second conformity; the characterised needs of own production a module includes are
     * authorised keeping their identity. There is no third signature.
     *
     * @param grant $grant
     * @param \stdClass $version
     * @param int $lastact The conformity just written.
     * @return array|null needs authorised (UUIDs), or null when the version is not approved yet.
     */
    private static function approve(grant $grant, \stdClass $version, int $lastact): ?array {
        global $DB;

        self::intact($version);
        $acts = $DB->get_records_select(
            'local_crea_act',
            "objecttype = 'version' AND objectid = :id AND action IN ('conform', 'carry')",
            ['id' => $version->id],
            'id ASC'
        );
        $roles = [];
        foreach ($acts as $act) {
            $roles[$act->result] = (int)$act->id;
        }
        if (
            array_diff(array_keys(self::ROLES), array_keys($roles))
                || self::blocks((string)$version->objecttype, (int)$version->objectid)
        ) {
            return null;
        }
        $needs = [];
        if ($version->objecttype === 'module') {
            foreach (self::module_needs((int)$version->objectid) as $need) {
                if ($need->origin === 'own' && $need->status === 'projected' && trim((string)$need->characterization) !== '') {
                    $DB->set_field('local_crea_need', 'status', 'authorized', ['id' => $need->id]);
                    $needs[] = $need->uuid;
                }
            }
        }
        act_log::record($grant->act_fields() + [
            'objecttype' => 'version',
            'objectid' => (int)$version->id,
            'objectversion' => (int)$version->version,
            'action' => 'approve',
            'result' => 'rule',
            'payload' => ['rule' => 'RF-C03-007', 'conformities' => array_values($roles), 'last' => $lastact,
                'needs' => $needs, 'sha256' => $version->sha256],
        ]);
        $DB->set_field('local_crea_version', 'status', 'approved', ['id' => $version->id]);
        return ['needs' => $needs];
    }

    /**
     * After an adoption of a curricular source or a template, record on each current copy that it is still the
     * one in force, with an explicit link to the adoption (Codex S16–S18 H3, question 1 approved by Alejandro):
     * its conformities stay because what it depends on did not change, not by omission. A copy whose dependencies
     * changed gets nothing and is reviewed again. Called inside the guarded write of the adoption.
     *
     * @param grant $grant Grant of the adoption.
     * @param int $projectid
     * @param int $actid The act of the adoption.
     * @param string $cause source or template.
     * @return int[] Ids of the versions kept.
     */
    public static function keep(grant $grant, int $projectid, int $actid, string $cause): array {
        global $DB;

        $states = [];
        foreach ($DB->get_records('local_crea_module', ['projectid' => $projectid, 'status' => 'active'], 'sortorder, id') as $m) {
            $states[] = self::module_state($m);
        }
        foreach (self::COMPONENTS as $kind) {
            if (self::component_id($projectid, $kind)) {
                $states[] = self::component_state($projectid, $kind);
            }
        }
        $needs = $DB->get_records_select('local_crea_need', 'projectid = :p AND moduleid IS NULL', ['p' => $projectid], 'id');
        foreach ($needs as $need) {
            $states[] = self::need_state($need);
        }
        $kept = [];
        foreach ($states as $state) {
            $version = $state['version'];
            if (!$version || $state['changed'] || $version->status === 'superseded') {
                continue;
            }
            act_log::record($grant->act_fields() + [
                'objecttype' => 'version',
                'objectid' => (int)$version->id,
                'objectversion' => (int)$version->version,
                'action' => 'keep',
                'result' => $cause,
                'payload' => ['adoption' => $actid, 'type' => (string)$version->objecttype, 'sha256' => $version->sha256,
                    'conformities' => array_map(fn($a) => (int)$a->id, $state['conf'])],
            ]);
            $kept[] = (int)$version->id;
        }
        return $kept;
    }

    /**
     * The conformity a carry comes from, following the chain of carries back to the act «conform» (Codex
     * S16–S18 H5). Older carries that cite another carry are resolved too; acts are never edited.
     *
     * @param \stdClass $act A conform or carry act.
     * @return \stdClass The original act «conform» (the act itself when it is one, or when the chain is broken).
     */
    public static function root(\stdClass $act): \stdClass {
        global $DB;

        $seen = [];
        while ($act->action === 'carry' && !isset($seen[(int)$act->id])) {
            $seen[(int)$act->id] = true;
            $payload = json_decode((string)$act->payload, true) ?: [];
            $from = isset($payload['root']) ? (int)$payload['root'] : (int)($payload['from'] ?? 0);
            $next = $from ? $DB->get_record('local_crea_act', ['id' => $from, 'projectid' => $act->projectid]) : false;
            if (!$next || !in_array($next->action, ['conform', 'carry'], true)) {
                break;
            }
            $act = $next;
        }
        return $act;
    }

    /**
     * Run a validation write; when it is refused because a fixed copy is damaged, record it once as an integrity
     * alert («version_altered») in a service write of its own, so the finding stays in the file although the act
     * was rolled back (Codex S16–S18 H1, like file_altered in S3).
     *
     * @param int $projectid
     * @param callable $write
     * @return mixed
     */
    private static function alerting(int $projectid, callable $write) {
        global $DB, $USER;

        try {
            return $write();
        } catch (rule_exception $e) {
            $versionid = (int)($e->a->version ?? 0);
            if ($e->rule === 'copydamaged' && $versionid && !$DB->is_transaction_started()) {
                try {
                    project_guard::service($projectid, function () use ($DB, $USER, $projectid, $versionid) {
                        $version = $DB->get_record('local_crea_version', ['id' => $versionid, 'projectid' => $projectid]);
                        if (
                            !$version || $DB->record_exists('local_crea_act', ['objecttype' => 'version',
                                'objectid' => $versionid, 'action' => 'version_altered'])
                        ) {
                            return;
                        }
                        act_log::record([
                            'projectid' => $projectid,
                            'objecttype' => 'version',
                            'objectid' => $versionid,
                            'objectversion' => (int)$version->version,
                            'action' => 'version_altered',
                            'func' => 'service',
                            'userid' => (int)$USER->id,
                            'payload' => ['sha256' => (string)$version->sha256, 'type' => (string)$version->objecttype],
                        ]);
                    });
                } catch (rule_exception $busy) {
                    if ($busy->rule !== 'busy') {
                        throw $busy;
                    }
                }
            }
            throw $e;
        }
    }

    /**
     * Refuse an act on a fixed copy that no longer matches its fingerprint (RN-010, RN-019; Codex S16–S18 H1):
     * the copy stays as it is, never rebuilt nor overwritten, and nothing is conformed, returned, carried or
     * approved on it.
     *
     * @param \stdClass $version
     * @throws rule_exception copydamaged
     */
    private static function intact(\stdClass $version): void {
        if (!snapshot::verify($version)) {
            throw new rule_exception('copydamaged', (object)['version' => (int)$version->id]);
        }
    }

    /**
     * Action of the access policy of a role.
     *
     * @param string $role
     * @return string
     */
    private static function action(string $role): string {
        if (!isset(self::ROLES[$role])) {
            throw new rule_exception('roleunknown');
        }
        return self::ROLES[$role];
    }

    /**
     * Active module of a project by its identity; another project's module is reported as missing.
     *
     * @param int $projectid
     * @param string $uuid
     * @return \stdClass
     */
    private static function module(int $projectid, string $uuid): \stdClass {
        global $DB;
        $module = $DB->get_record('local_crea_module', ['projectid' => $projectid, 'uuid' => $uuid, 'status' => 'active']);
        if (!$module) {
            throw new \local_crea\local\access\access_denied();
        }
        return $module;
    }
}
