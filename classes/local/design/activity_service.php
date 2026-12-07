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

/**
 * Design of a module by its DI (RF-C03-002, HU-C03-002, D2): the dedication and typology the DI fixes,
 * the lessons of Explora with their pages, and the orientation for the tutor of each activity.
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
     * @return \stdClass The lesson.
     */
    public static function save_lesson(
        int $projectid,
        int $expectedrevision,
        string $moduleuuid,
        string $activityuuid,
        array $data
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
                $hours
            ) {
                global $DB;

                $module = self::module((int)$project->id, $moduleuuid);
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
                }
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => $action,
                    'result' => 'saved',
                    'payload' => $payload,
                ]);
                return $DB->get_record('local_crea_activity', ['id' => $row->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * The orientation for the tutor, edited in its activity of origin: the tutoring guide reads it and
     * has no copy (RF-C03-001, UI-C03-003).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $activityuuid
     * @param string $orientation
     * @return \stdClass The activity.
     */
    public static function save_orientation(
        int $projectid,
        int $expectedrevision,
        string $activityuuid,
        string $orientation
    ): \stdClass {
        $orientation = self::text($orientation);
        if ($orientation === '') {
            throw new rule_exception('orientationrequired');
        }
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($activityuuid, $orientation) {
                global $DB;

                $row = self::activity((int)$project->id, $activityuuid);
                if ((string)$row->orientation === $orientation) {
                    throw new rule_exception('designunchanged');
                }
                $module = $DB->get_record('local_crea_module', ['id' => $row->moduleid], '*', MUST_EXIST);
                $DB->update_record('local_crea_activity', (object)['id' => $row->id, 'orientation' => $orientation,
                    'timemodified' => time()]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => 'edit_orientation',
                    'result' => 'saved',
                    'payload' => ['module' => $module->uuid, 'uuid' => $row->uuid, 'before' => $row->orientation,
                        'after' => $orientation],
                ]);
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
     * @return \stdClass The page.
     */
    public static function save_page(
        int $projectid,
        int $expectedrevision,
        string $activityuuid,
        string $pageuuid,
        array $data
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
            function (\stdClass $project, grant $grant) use ($activityuuid, $pageuuid, $title, $intention, $theme) {
                global $DB;

                $lesson = self::activity((int)$project->id, $activityuuid);
                if ($lesson->modkind !== 'lesson') {
                    throw new rule_exception('designnotfound');
                }
                $module = $DB->get_record('local_crea_module', ['id' => $lesson->moduleid], '*', MUST_EXIST);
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
                }
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'module',
                    'objectid' => (int)$module->id,
                    'objectversion' => (int)$module->version,
                    'action' => $action,
                    'result' => 'saved',
                    'payload' => $payload,
                ]);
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
