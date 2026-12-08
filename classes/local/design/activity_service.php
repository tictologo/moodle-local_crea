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

namespace local_crea\local\design;

use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\local\project\project_guard;
use local_crea\local\validation\validation_service;

/**
 * Design of a module by its DI (RF-C03-002, RF-C03-003, HU-C03-002, HU-C03-003, D2): the dedication and
 * typology the DI fixes, the lessons of Explora with their pages, the activities of Comparte and Demuestra
 * with their contribution to the matrix, and the orientation for the tutor of each activity.
 *
 * Every write goes through project_guard with the act `edit_design`: only the assigned DI of an active
 * project in development (RN-002, RN-008), checked again inside the project lock, with the revision the
 * DI had open (RN-023). Every object is looked up by its UUID inside the project, so a key of another
 * project is the same as a key that does not exist. The author of each change stays in its act.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class activity_service {
    /** @var string[] Moments of a module, in route order. */
    public const MOMENTS = ['explore', 'share', 'demonstrate'];

    /** @var string[] Native activities of Comparte and Demuestra (RF-C03-003). */
    public const MODKINDS = ['forum', 'assign', 'quiz'];

    /** @var string[] Modalities of an activity of Comparte or Demuestra. */
    public const MODALITIES = ['individual', 'collaborative', 'mixed'];

    /** @var string[] Evaluative character of an activity: only a summative one contributes (RN-016). */
    public const EVALUATIVE = ['none', 'diagnostic', 'formative', 'summative'];

    /** @var int Whole summative grade, in hundredths of a percentage point (RN-016). */
    public const MAX_WEIGHT = 10000;

    /** @var int Largest dedication of one activity or module, in hundredths (a whole program never reaches it). */
    private const MAX_HOURS = 100000;

    /**
     * The DI fixes the dedication and typology of a module (D2): the proposal of the source is a starting
     * point. Once a version of the module was presented, its hours change only through a change of
     * structure (RF-C03-009, S18).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $moduleuuid
     * @param string $typology One of {@see module_service::TYPOLOGIES}.
     * @param int $hours Hundredths of an hour.
     * @return \stdClass The module.
     */
    public static function fix_module(
        int $projectid,
        int $expectedrevision,
        string $moduleuuid,
        string $typology,
        int $hours
    ): \stdClass {
        if (!in_array($typology, module_service::TYPOLOGIES, true)) {
            throw new rule_exception('typologyinvalid');
        }
        self::check_hours($hours);
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($moduleuuid, $typology, $hours) {
                global $DB;

                $module = self::module((int)$project->id, $moduleuuid);
                if ((int)$module->version > 0) {
                    throw new rule_exception('modulepresented');
                }
                $before = ['typology' => $module->typology, 'hours' => $module->hours !== null ? (int)$module->hours : null];
                if ($before === ['typology' => $typology, 'hours' => $hours] && self::fixed((int)$module->id)) {
                    throw new rule_exception('designunchanged');
                }
                $DB->update_record('local_crea_module', (object)['id' => $module->id, 'typology' => $typology,
                    'hours' => $hours, 'timemodified' => time()]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => 'fix_module',
                    'result' => 'fixed',
                    'payload' => ['uuid' => $module->uuid, 'before' => $before,
                        'after' => ['typology' => $typology, 'hours' => $hours]],
                ]);
                return $DB->get_record('local_crea_module', ['id' => $module->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * Add or edit a lesson of Explora (RF-C03-002). A new lesson goes after the last one; editing never
     * moves it. Explora has only lessons in this version: other diagnostic activities are future (PA-C03-002B).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $moduleuuid
     * @param string $activityuuid Empty to add.
     * @param array $data title, intention, hours (hundredths), orientation.
     * @param array $change class and reason of the change when the module has a copy (S17-3).
     * @return \stdClass The lesson.
     */
    public static function save_lesson(
        int $projectid,
        int $expectedrevision,
        string $moduleuuid,
        string $activityuuid,
        array $data,
        array $change = []
    ): \stdClass {
        $title = self::text($data['title'] ?? '', 255);
        $intention = self::text($data['intention'] ?? '');
        $orientation = self::text($data['orientation'] ?? '');
        $hours = (int)($data['hours'] ?? 0);
        if ($title === '' || $intention === '') {
            throw new rule_exception('designincomplete');
        }
        self::check_hours($hours);
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (
                \stdClass $project,
                grant $grant
            ) use (
                $moduleuuid,
                $activityuuid,
                $title,
                $intention,
                $orientation,
                $hours,
                $change
            ) {
                global $DB;

                $module = self::module((int)$project->id, $moduleuuid);
                $state = validation_service::module_state($module);
                $kinds = ['didactic'];
                $now = time();
                $fields = ['title' => $title, 'intention' => $intention, 'hours' => $hours,
                    'orientation' => $orientation !== '' ? $orientation : null];
                if ($activityuuid === '') {
                    $row = (object)($fields + [
                        'moduleid' => (int)$module->id,
                        'uuid' => \core\uuid::generate(),
                        'moment' => 'explore',
                        'modkind' => 'lesson',
                        'evaluative' => 'none',
                        'sortorder' => self::next_order('local_crea_activity', ['moduleid' => (int)$module->id,
                            'moment' => 'explore']),
                        'status' => 'active',
                        'timecreated' => $now,
                        'timemodified' => $now,
                    ]);
                    $row->id = (int)$DB->insert_record('local_crea_activity', $row);
                    $action = 'add_activity';
                    $payload = ['module' => $module->uuid, 'uuid' => $row->uuid, 'moment' => 'explore', 'modkind' => 'lesson',
                        'after' => $fields];
                } else {
                    $row = self::activity((int)$project->id, $activityuuid);
                    if ($row->modkind !== 'lesson' || (int)$row->moduleid !== (int)$module->id) {
                        throw new rule_exception('designnotfound');
                    }
                    $before = ['title' => $row->title, 'intention' => $row->intention, 'hours' => (int)$row->hours,
                        'orientation' => $row->orientation];
                    if ($before === $fields) {
                        throw new rule_exception('designunchanged');
                    }
                    $DB->update_record('local_crea_activity', (object)($fields + ['id' => $row->id, 'timemodified' => $now]));
                    $action = 'edit_activity';
                    $payload = ['module' => $module->uuid, 'uuid' => $row->uuid, 'before' => $before, 'after' => $fields];
                    $kinds = validation_service::kinds(
                        $state,
                        $before['hours'] === $fields['hours'],
                        self::only($before, $fields, ['orientation']) ? ['tutoring'] : []
                    );
                }
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => $action,
                    'result' => 'saved',
                    'payload' => $payload,
                ]);
                validation_service::after_edit($grant, $module, $state, $actid, $change, $kinds);
                return $DB->get_record('local_crea_activity', ['id' => $row->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * Whether two sets of fields differ only in the given keys (and differ at all).
     *
     * @param array|null $before
     * @param array $after
     * @param string[] $keys
     * @return bool
     */
    private static function only(?array $before, array $after, array $keys): bool {
        if ($before === null || $before === $after) {
            return false;
        }
        foreach ($after as $key => $value) {
            if (!in_array($key, $keys, true) && ($before[$key] ?? null) !== $value) {
                return false;
            }
        }
        return true;
    }

    /**
     * Add or edit an activity of Comparte or Demuestra (RF-C03-003, HU-C03-003): forum, assignment or quiz,
     * with its modality, its evaluative character, the orientation for the tutor, the criteria (Demuestra)
     * and its contribution to the integral matrix. The activity is the only source the summary, the guide,
     * the matrix and the construction read: the contribution is stored against it, never as a copy.
     *
     * Only a summative activity contributes (RN-016): a contribution to a formative, diagnostic or
     * non-evaluated activity is refused and nothing is saved (PA-C03-003B). When a summative activity stops
     * being summative with no contribution, its contributions go with it, and no other activity changes.
     * The contribution of the form is the one to the essential objective of the module; the transversal
     * ones are reconciled in the matrix (RF-C03-004, S14).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $moduleuuid
     * @param string $moment share or demonstrate.
     * @param string $activityuuid Empty to add.
     * @param array $data title, intention, hours (hundredths), modkind, modality, evaluative, orientation,
     *                    criteria (Demuestra), weight (hundredths of a percentage point).
     * @param array $change class and reason of the change when the module has a copy (S17-3).
     * @return \stdClass The activity.
     */
    public static function save_activity(
        int $projectid,
        int $expectedrevision,
        string $moduleuuid,
        string $moment,
        string $activityuuid,
        array $data,
        array $change = []
    ): \stdClass {
        if ($moment !== 'share' && $moment !== 'demonstrate') {
            throw new rule_exception('designnotfound');
        }
        $fields = [
            'title' => self::text($data['title'] ?? '', 255),
            'intention' => self::text($data['intention'] ?? ''),
            'hours' => (int)($data['hours'] ?? 0),
            'modkind' => (string)($data['modkind'] ?? ''),
            'modality' => (string)($data['modality'] ?? ''),
            'evaluative' => (string)($data['evaluative'] ?? ''),
            'orientation' => self::text($data['orientation'] ?? ''),
            'criteria' => $moment === 'demonstrate' ? self::text($data['criteria'] ?? '') : '',
        ];
        $fields['orientation'] = $fields['orientation'] !== '' ? $fields['orientation'] : null;
        $fields['criteria'] = $fields['criteria'] !== '' ? $fields['criteria'] : null;
        // P5 gives a contribution by objective (UUID => hundredths); P4 gave only the essential one.
        $weights = isset($data['weights']) ? self::check_weights((array)$data['weights'], $fields['evaluative']) : null;
        $weight = self::legacy_weight($data['weight'] ?? 0);
        if ($fields['title'] === '' || $fields['intention'] === '') {
            throw new rule_exception('designincomplete');
        }
        self::check_hours($fields['hours']);
        if (
            !in_array($fields['modkind'], self::MODKINDS, true) || !in_array($fields['modality'], self::MODALITIES, true)
            || !in_array($fields['evaluative'], self::EVALUATIVE, true)
        ) {
            throw new rule_exception('activityinvalid');
        }
        if ($weight > 0 && $fields['evaluative'] !== 'summative') {
            throw new rule_exception('weightnotsummative');
        }
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (
                \stdClass $project,
                grant $grant
            ) use (
                $moduleuuid,
                $moment,
                $activityuuid,
                $fields,
                $weight,
                $weights,
                $change
            ) {
                global $DB;

                $module = self::module((int)$project->id, $moduleuuid);
                $state = validation_service::module_state($module);
                $objective = (string)$module->objectiveuuid;
                $now = time();
                if ($activityuuid === '') {
                    $row = (object)($fields + [
                        'moduleid' => (int)$module->id,
                        'uuid' => \core\uuid::generate(),
                        'moment' => $moment,
                        'sortorder' => self::next_order('local_crea_activity', ['moduleid' => (int)$module->id,
                            'moment' => $moment]),
                        'status' => 'active',
                        'timecreated' => $now,
                        'timemodified' => $now,
                    ]);
                    $row->id = (int)$DB->insert_record('local_crea_activity', $row);
                    $before = null;
                    $contributions = [];
                    $action = 'add_activity';
                } else {
                    $row = self::activity((int)$project->id, $activityuuid);
                    if ($row->moment !== $moment || (int)$row->moduleid !== (int)$module->id) {
                        throw new rule_exception('designnotfound');
                    }
                    $before = [];
                    foreach (array_keys($fields) as $key) {
                        $before[$key] = $key === 'hours' ? (int)$row->hours : $row->$key;
                    }
                    $contributions = self::contributions((int)$row->id);
                    $action = 'edit_activity';
                }
                // Only a summative activity keeps contributions (RN-016).
                if ($fields['evaluative'] !== 'summative') {
                    $after = [];
                } else if ($weights !== null) {
                    $after = self::merge_weights((int)$project->id, $contributions, $weights);
                } else {
                    $after = self::merge_weights((int)$project->id, $contributions, [$objective => $weight]);
                }
                if ($before === $fields && $after === $contributions) {
                    throw new rule_exception('designunchanged');
                }
                if ($before !== null && $before !== $fields) {
                    $DB->update_record('local_crea_activity', (object)($fields + ['id' => $row->id, 'timemodified' => $now]));
                }
                self::write_contributions((int)$row->id, $contributions, $after, $now);
                $kinds = ['didactic'];
                if ($before !== null) {
                    $same = fn(array $keys) => !array_diff_assoc(
                        array_intersect_key($fields, array_flip($keys)),
                        array_intersect_key($before, array_flip($keys))
                    );
                    $also = [];
                    if (self::only($before, $fields, ['orientation']) && $after === $contributions) {
                        $also[] = 'tutoring';
                    }
                    if ($same(['title', 'intention', 'hours', 'modkind', 'orientation'])) {
                        $also[] = 'evaluative';
                    }
                    $kinds = validation_service::kinds(
                        $state,
                        $same(['hours', 'modkind', 'modality', 'evaluative', 'criteria']) && $after === $contributions,
                        $also
                    );
                }
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => $action,
                    'result' => 'saved',
                    'payload' => ['module' => $module->uuid, 'uuid' => $row->uuid, 'moment' => $moment,
                        'title' => $fields['title'], 'modkind' => $fields['modkind'], 'before' => $before, 'after' => $fields,
                        'contributionsbefore' => $contributions, 'contributionsafter' => $after],
                ]);
                validation_service::after_edit($grant, $module, $state, $actid, $change, $kinds);
                return $DB->get_record('local_crea_activity', ['id' => $row->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * «Contribuciones» of the matrix (P5 contrib_form, RF-C03-004, HU-C03-004): the DI adjusts, in the activity
     * of origin, its contribution to each objective of the matrix, essential or transversal. The matrix is
     * recomputed from this only source; the act records the evaluative change with the contributions before
     * and after and the version of the module it affects (PA-C03-004A).
     *
     * Each value goes from 0 to 100 with up to two decimals; an activity that is not summative contributes
     * nothing (RN-016). A wrong value is refused and nothing is saved; nothing is ever corrected or spread
     * automatically (PA-C03-004B).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $activityuuid Activity of Comparte or Demuestra.
     * @param int[] $weights Objective UUID => hundredths of a percentage point; a column left out keeps its value.
     * @return \stdClass The activity.
     */
    public static function save_contributions(
        int $projectid,
        int $expectedrevision,
        string $activityuuid,
        array $weights
    ): \stdClass {
        foreach ($weights as $weight) {
            if (!is_int($weight) || $weight < 0 || $weight > self::MAX_WEIGHT) {
                throw new rule_exception('weightinvalid');
            }
        }
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($activityuuid, $weights) {
                global $DB;

                $row = self::activity((int)$project->id, $activityuuid);
                if (!in_array($row->moment, evaluation_service::MOMENTS, true)) {
                    throw new rule_exception('designnotfound');
                }
                self::check_weights($weights, (string)$row->evaluative);
                $module = $DB->get_record('local_crea_module', ['id' => $row->moduleid], '*', MUST_EXIST);
                $before = self::contributions((int)$row->id);
                $after = self::merge_weights((int)$project->id, $before, $weights);
                if ($after === $before) {
                    throw new rule_exception('designunchanged');
                }
                self::write_contributions((int)$row->id, $before, $after, time());
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => 'edit_contributions',
                    'result' => 'saved',
                    'payload' => ['module' => $module->uuid, 'uuid' => $row->uuid, 'moment' => $row->moment,
                        'title' => $row->title, 'component' => 'evaluation', 'contributionsbefore' => $before,
                        'contributionsafter' => $after,
                        'affected' => ['module' => $module->uuid, 'version' => (int)$module->version]],
                ]);
                return $row;
            }
        );
    }

    /**
     * Check the contributions typed for an activity: whole hundredths from 0 to 100 % and none for an activity
     * that is not summative (RN-016).
     *
     * @param array $weights Objective UUID => hundredths.
     * @param string $evaluative
     * @return int[]
     */
    private static function check_weights(array $weights, string $evaluative): array {
        foreach ($weights as $uuid => $weight) {
            if (!is_int($weight) || $weight < 0 || $weight > self::MAX_WEIGHT || (string)$uuid === '') {
                throw new rule_exception('weightinvalid');
            }
        }
        if ($evaluative !== 'summative' && array_filter($weights)) {
            throw new rule_exception('weightnotsummative');
        }
        return $weights;
    }

    /**
     * The contribution of the essential objective as P4 sent it (entry kept by S14-2): whole hundredths from
     * 0 to 100 %, as an integer or a string of digits. Anything else is refused before any conversion; a
     * fraction is never truncated (S15-7).
     *
     * @param mixed $value
     * @return int
     */
    private static function legacy_weight($value): int {
        if (is_string($value) && preg_match('/^\d{1,5}$/', $value)) {
            $value = (int)$value;
        }
        if (!is_int($value) || $value < 0 || $value > self::MAX_WEIGHT) {
            throw new rule_exception('weightinvalid');
        }
        return $value;
    }

    /**
     * New contributions of an activity: the typed ones replace those of their columns. A contribution to an
     * objective that is no longer a column, or whose essential objective left the adopted source (retired
     * column), stays until the DI withdraws it: the first only with a zero, the second keeps its value or goes down,
     * never up (S14-2, S15-6).
     * An objective that is not a column cannot be set.
     *
     * @param int $projectid
     * @param int[] $before Objective UUID => hundredths.
     * @param int[] $weights Objective UUID => hundredths.
     * @return int[] Sorted by objective, without zeros.
     */
    private static function merge_weights(int $projectid, array $before, array $weights): array {
        $columns = [];
        foreach (evaluation_service::objectives($projectid) as $objective) {
            $columns[$objective['uuid']] = !$objective['retired'];
        }
        $after = $before;
        foreach ($weights as $uuid => $weight) {
            $uuid = (string)$uuid;
            $live = $columns[$uuid] ?? null;
            if ($live === null && !($weight === 0 && isset($before[$uuid]))) {
                throw new rule_exception('designnotfound');
            }
            if ($live === false && $weight > ($before[$uuid] ?? 0)) {
                throw new rule_exception('weightretired');
            }
            unset($after[$uuid]);
            if ($weight > 0) {
                $after[$uuid] = $weight;
            }
        }
        ksort($after);
        return $after;
    }

    /**
     * Contributions of an activity to the matrix, by objective, in hundredths of a percentage point.
     *
     * @param int $activityid
     * @return int[] objectiveuuid => weight, sorted by objective.
     */
    public static function contributions(int $activityid): array {
        global $DB;
        $rows = $DB->get_records_menu(
            'local_crea_contribution',
            ['activityid' => $activityid],
            'objectiveuuid ASC',
            'objectiveuuid, weight'
        );
        $rows = array_map('intval', $rows);
        ksort($rows);
        return $rows;
    }

    /**
     * Rows of the integral matrix of a project, read from each summative activity of origin (RF-C03-003,
     * UI-C03-003): module, moment, activity, objective, weight and whether the objective is the essential
     * one of the module. The matrix has no copy; it is edited in the activity.
     *
     * @param int $projectid
     * @return \stdClass[] In module, moment and activity order.
     */
    public static function matrix(int $projectid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            "SELECT c.id, c.objectiveuuid, c.weight, a.uuid AS activityuuid, a.title, a.moment, a.evaluative,
                    a.sortorder AS asort, m.uuid AS moduleuuid, m.sortorder AS msort, m.objectiveuuid AS essential
               FROM {local_crea_contribution} c
               JOIN {local_crea_activity} a ON a.id = c.activityid
               JOIN {local_crea_module} m ON m.id = a.moduleid
              WHERE m.projectid = ? AND m.status = 'active' AND a.status = 'active' AND a.evaluative = 'summative'",
            [$projectid]
        );
        // Route order (Explora, Comparte, Demuestra), not the alphabetical one of the moment key.
        $order = array_flip(self::MOMENTS);
        $rows = array_values($rows);
        usort($rows, fn($x, $y) => [(int)$x->msort, $order[$x->moment], (int)$x->asort, $x->objectiveuuid]
            <=> [(int)$y->msort, $order[$y->moment], (int)$y->asort, $y->objectiveuuid]);
        foreach ($rows as $row) {
            $row->weight = (int)$row->weight;
            $row->isessential = $row->objectiveuuid === $row->essential;
        }
        return $rows;
    }

    /**
     * Store the contributions of an activity: only the rows that change are touched.
     *
     * @param int $activityid
     * @param int[] $before objectiveuuid => weight.
     * @param int[] $after objectiveuuid => weight.
     * @param int $now
     */
    private static function write_contributions(int $activityid, array $before, array $after, int $now): void {
        global $DB;
        foreach ($before as $objective => $weight) {
            if (!isset($after[$objective])) {
                $DB->delete_records('local_crea_contribution', ['activityid' => $activityid, 'objectiveuuid' => $objective]);
            }
        }
        foreach ($after as $objective => $weight) {
            if (!isset($before[$objective])) {
                $DB->insert_record('local_crea_contribution', (object)['activityid' => $activityid,
                    'objectiveuuid' => (string)$objective, 'weight' => $weight, 'timecreated' => $now, 'timemodified' => $now]);
            } else if ($before[$objective] !== $weight) {
                $DB->set_field('local_crea_contribution', 'weight', $weight, ['activityid' => $activityid,
                    'objectiveuuid' => (string)$objective]);
                $DB->set_field('local_crea_contribution', 'timemodified', $now, ['activityid' => $activityid,
                    'objectiveuuid' => (string)$objective]);
            }
        }
    }

    /**
     * The orientation for the tutor, edited in its activity of origin: the tutoring guide reads it and
     * has no copy (RF-C03-001, UI-C03-003).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $activityuuid
     * @param string $orientation
     * @param array $change class and reason of the change when the module has a copy (S17-3).
     * @return \stdClass The activity.
     */
    public static function save_orientation(
        int $projectid,
        int $expectedrevision,
        string $activityuuid,
        string $orientation,
        array $change = []
    ): \stdClass {
        $orientation = self::text($orientation);
        if ($orientation === '') {
            throw new rule_exception('orientationrequired');
        }
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($activityuuid, $orientation, $change) {
                global $DB;

                $row = self::activity((int)$project->id, $activityuuid);
                if ((string)$row->orientation === $orientation) {
                    throw new rule_exception('designunchanged');
                }
                $module = $DB->get_record('local_crea_module', ['id' => $row->moduleid], '*', MUST_EXIST);
                $state = validation_service::module_state($module);
                $DB->update_record('local_crea_activity', (object)['id' => $row->id, 'orientation' => $orientation,
                    'timemodified' => time()]);
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => 'edit_orientation',
                    'result' => 'saved',
                    'payload' => ['module' => $module->uuid, 'uuid' => $row->uuid, 'before' => $row->orientation,
                        'after' => $orientation],
                ]);
                validation_service::after_edit(
                    $grant,
                    $module,
                    $state,
                    $actid,
                    $change,
                    validation_service::kinds($state, true, ['tutoring'])
                );
                return $DB->get_record('local_crea_activity', ['id' => $row->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * Add or edit a page of a lesson («Editar directo», RF-C03-002). A new page goes at the end; editing
     * never changes the order of the pages. The theme, when given, is one of the module in the adopted source.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $activityuuid Lesson.
     * @param string $pageuuid Empty to add.
     * @param array $data title, intention, theme.
     * @param array $change class and reason of the change when the module has a copy (S17-3).
     * @return \stdClass The page.
     */
    public static function save_page(
        int $projectid,
        int $expectedrevision,
        string $activityuuid,
        string $pageuuid,
        array $data,
        array $change = []
    ): \stdClass {
        $title = self::text($data['title'] ?? '', 255);
        $intention = self::text($data['intention'] ?? '');
        $theme = self::text($data['theme'] ?? '', 255);
        if ($title === '' || $intention === '') {
            throw new rule_exception('pageincomplete');
        }
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($activityuuid, $pageuuid, $title, $intention, $theme, $change) {
                global $DB;

                $lesson = self::activity((int)$project->id, $activityuuid);
                if ($lesson->modkind !== 'lesson') {
                    throw new rule_exception('designnotfound');
                }
                $module = $DB->get_record('local_crea_module', ['id' => $lesson->moduleid], '*', MUST_EXIST);
                $state = validation_service::module_state($module);
                $kinds = ['didactic'];
                $kept = $pageuuid !== '' && $theme === (string)$DB->get_field(
                    'local_crea_page',
                    'theme',
                    ['uuid' => $pageuuid, 'activityid' => $lesson->id]
                );
                // A theme kept from before stays valid even if a later source no longer lists it.
                if ($theme !== '' && !$kept && !in_array($theme, self::themes((int)$project->id, (string)$module->uuid), true)) {
                    throw new rule_exception('themeinvalid');
                }
                $now = time();
                $fields = ['title' => $title, 'intention' => $intention, 'theme' => $theme !== '' ? $theme : null];
                if ($pageuuid === '') {
                    $row = (object)($fields + [
                        'activityid' => (int)$lesson->id,
                        'uuid' => \core\uuid::generate(),
                        'sortorder' => self::next_order('local_crea_page', ['activityid' => (int)$lesson->id]),
                        'status' => 'active',
                        'timecreated' => $now,
                        'timemodified' => $now,
                    ]);
                    $row->id = (int)$DB->insert_record('local_crea_page', $row);
                    $action = 'add_page';
                    $payload = ['module' => $module->uuid, 'lesson' => $lesson->uuid, 'uuid' => $row->uuid, 'after' => $fields];
                } else {
                    $row = $DB->get_record('local_crea_page', ['uuid' => $pageuuid, 'activityid' => $lesson->id,
                        'status' => 'active']);
                    if (!$row) {
                        throw new rule_exception('designnotfound');
                    }
                    $before = ['title' => $row->title, 'intention' => $row->intention, 'theme' => $row->theme];
                    if ($before === $fields) {
                        throw new rule_exception('designunchanged');
                    }
                    $DB->update_record('local_crea_page', (object)($fields + ['id' => $row->id, 'timemodified' => $now]));
                    $action = 'edit_page';
                    $payload = ['module' => $module->uuid, 'lesson' => $lesson->uuid, 'uuid' => $row->uuid,
                        'before' => $before, 'after' => $fields];
                    $kinds = validation_service::kinds($state, $before['theme'] === $fields['theme']);
                }
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => $action,
                    'result' => 'saved',
                    'payload' => $payload,
                ]);
                validation_service::after_edit($grant, $module, $state, $actid, $change, $kinds);
                return $DB->get_record('local_crea_page', ['id' => $row->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * Active activities of a module in a moment, in their order.
     *
     * @param int $moduleid
     * @param string $moment
     * @return \stdClass[]
     */
    public static function activities(int $moduleid, string $moment): array {
        global $DB;
        return array_values($DB->get_records('local_crea_activity', ['moduleid' => $moduleid, 'moment' => $moment,
            'status' => 'active'], 'sortorder ASC, id ASC'));
    }

    /**
     * Active pages of a lesson, in their order.
     *
     * @param int $activityid
     * @return \stdClass[]
     */
    public static function pages(int $activityid): array {
        global $DB;
        return array_values($DB->get_records(
            'local_crea_page',
            ['activityid' => $activityid, 'status' => 'active'],
            'sortorder ASC, id ASC'
        ));
    }

    /**
     * Hours of each moment of a module, in hundredths: the route of «Información del módulo».
     *
     * @param int $moduleid
     * @return int[] moment => hundredths.
     */
    public static function route(int $moduleid): array {
        global $DB;
        $route = array_fill_keys(self::MOMENTS, 0);
        $rows = $DB->get_records_sql(
            "SELECT moment, SUM(hours) AS hours, COUNT(1) AS n
               FROM {local_crea_activity}
              WHERE moduleid = ? AND status = 'active'
           GROUP BY moment",
            [$moduleid]
        );
        foreach ($rows as $row) {
            if (isset($route[$row->moment])) {
                $route[$row->moment] = (int)$row->hours;
            }
        }
        return $route;
    }

    /**
     * Number of active activities of a module (all moments).
     *
     * @param int $moduleid
     * @return int
     */
    public static function count(int $moduleid): int {
        global $DB;
        return $DB->count_records('local_crea_activity', ['moduleid' => $moduleid, 'status' => 'active']);
    }

    /**
     * Whether the DI already fixed the dedication and typology of a module (D2): its act says so.
     *
     * @param int $moduleid
     * @return bool
     */
    public static function fixed(int $moduleid): bool {
        global $DB;
        return $DB->record_exists('local_crea_act', ['objecttype' => 'module', 'objectid' => $moduleid,
            'action' => 'fix_module']);
    }

    /**
     * Themes of a module in the adopted source, the only ones a page may refer to.
     *
     * @param int $projectid
     * @param string $moduleuuid
     * @return string[]
     */
    public static function themes(int $projectid, string $moduleuuid): array {
        foreach (module_service::read($projectid) as $module) {
            if ($module['key'] === $moduleuuid) {
                return array_values(array_map('strval', $module['themes']));
            }
        }
        return [];
    }

    /**
     * Active module of a project by its UUID.
     *
     * @param int $projectid
     * @param string $uuid
     * @return \stdClass
     */
    private static function module(int $projectid, string $uuid): \stdClass {
        global $DB;
        $module = $DB->get_record('local_crea_module', ['projectid' => $projectid, 'uuid' => $uuid, 'status' => 'active']);
        if (!$module) {
            throw new rule_exception('designnotfound');
        }
        return $module;
    }

    /**
     * Active activity of a project by its UUID: an activity of another project is not found.
     *
     * @param int $projectid
     * @param string $uuid
     * @return \stdClass
     */
    private static function activity(int $projectid, string $uuid): \stdClass {
        global $DB;
        $row = $DB->get_record_sql(
            "SELECT a.*
               FROM {local_crea_activity} a
               JOIN {local_crea_module} m ON m.id = a.moduleid
              WHERE a.uuid = ? AND a.status = 'active' AND m.projectid = ? AND m.status = 'active'",
            [$uuid, $projectid]
        );
        if (!$row) {
            throw new rule_exception('designnotfound');
        }
        return $row;
    }

    /**
     * Next position at the end of a list.
     *
     * @param string $table
     * @param array $conditions
     * @return int
     */
    private static function next_order(string $table, array $conditions): int {
        global $DB;
        $where = implode(' AND ', array_map(fn($k) => "$k = :$k", array_keys($conditions)));
        return (int)$DB->get_field_sql("SELECT COALESCE(MAX(sortorder), 0) FROM {{$table}} WHERE $where", $conditions) + 1;
    }

    /**
     * Hours of an activity or module: more than zero, in quarters of an hour as P4 asks.
     *
     * @param int $hours Hundredths.
     */
    private static function check_hours(int $hours): void {
        if ($hours <= 0 || $hours > self::MAX_HOURS || $hours % 25 !== 0) {
            throw new rule_exception('hoursinvalid');
        }
    }

    /**
     * Plain text, trimmed and cut to a length.
     *
     * @param mixed $value
     * @param int $max 0 = no limit.
     * @return string
     */
    private static function text($value, int $max = 0): string {
        $text = trim(clean_param((string)$value, PARAM_TEXT));
        return $max > 0 ? \core_text::substr($text, 0, $max) : $text;
    }
}
