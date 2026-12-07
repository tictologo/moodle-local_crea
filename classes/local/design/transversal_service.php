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
 * Transversal design of the course (P5, UI-C03-003): the institutional presentation of five pages
 * (RF-C03-005, HU-C03-005), the general orientation of the tutoring guide and the general resources
 * without an artificial module (RF-C03-006, HU-C03-006).
 *
 * Only the own text of each component lives here: the route of the presentation and the guide read the
 * activities of origin and keep no copy. Every write goes through project_guard with the act `edit_design`
 * (RN-002, RN-008) and the revision the DI had open (RN-023); its author stays in the act. Reading never
 * writes: a component gets its row (and its identity) with its first saved text, and never a second one
 * of the same kind (S15-1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class transversal_service {
    /** @var string[] Components with own text. */
    public const KINDS = ['presentation', 'guide'];

    /** @var string[] The five pages of «Conoce tu ruta de aprendizaje», in order (RF-C03-005). */
    public const PAGES = ['about', 'goals', 'route', 'support', 'commitments'];

    /** @var string The page whose list of activities is read from the modules. */
    public const ROUTE_PAGE = 'route';

    /** @var int Acts read for the record of a component: the most recent (volume of the MVP, S9-16). */
    private const LOG_READ = 200;

    /** @var string[] Typologies of a general resource (P5). */
    public const TYPOLOGIES = ['video', 'infographic', 'document', 'podcast', 'interactive'];

    /** @var string[] Origins of a resource (P5). */
    public const ORIGINS = ['own', 'curation', 'reuse'];

    /** @var string[] Transversal uses of a general resource (P5). */
    public const PLACEMENTS = ['presentation', 'course', 'guide'];

    /**
     * Save the text of one page of the presentation. A page is never left empty (PA-C03-005B).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $page One of {@see self::PAGES}.
     * @param string $text
     * @return \stdClass The component.
     */
    public static function save_page(int $projectid, int $expectedrevision, string $page, string $text): \stdClass {
        if (!in_array($page, self::PAGES, true)) {
            throw new rule_exception('designnotfound');
        }
        $text = self::text($text);
        if ($text === '') {
            throw new rule_exception('pagerequired');
        }
        return self::save_text($projectid, $expectedrevision, 'presentation', 'edit_presentation', $page, $text);
    }

    /**
     * Save the general orientation of the tutoring guide: its only own text. The orientation of each
     * activity is edited in its origin (PA-C03-006B).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $text
     * @return \stdClass The component.
     */
    public static function save_orientation(int $projectid, int $expectedrevision, string $text): \stdClass {
        $text = self::text($text);
        if ($text === '') {
            throw new rule_exception('orientationrequired');
        }
        return self::save_text($projectid, $expectedrevision, 'guide', 'edit_guide', 'orientation', $text);
    }

    /**
     * Incorporate a general resource: a need of the whole course, with no module (T1, P5). It stays
     * projected; its characterisation, script and authorisation are C04.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param array $data title, intention, typology, origin, placement.
     * @return \stdClass The need.
     */
    public static function add_resource(int $projectid, int $expectedrevision, array $data): \stdClass {
        $fields = [
            'title' => self::text($data['title'] ?? '', 255),
            'intention' => self::text($data['intention'] ?? ''),
            'typology' => (string)($data['typology'] ?? ''),
            'origin' => (string)($data['origin'] ?? ''),
            'placement' => (string)($data['placement'] ?? ''),
        ];
        if ($fields['title'] === '' || $fields['intention'] === '') {
            throw new rule_exception('resourcerequired');
        }
        if (
            !in_array($fields['typology'], self::TYPOLOGIES, true) || !in_array($fields['origin'], self::ORIGINS, true)
            || !in_array($fields['placement'], self::PLACEMENTS, true)
        ) {
            throw new rule_exception('resourceinvalid');
        }
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($fields) {
                global $DB;

                $now = time();
                $row = (object)($fields + [
                    'projectid' => (int)$project->id,
                    'uuid' => \core\uuid::generate(),
                    'moduleid' => null,
                    'activityid' => null,
                    'status' => $fields['origin'] === 'own' ? 'projected' : 'toverify',
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                $row->id = (int)$DB->insert_record('local_crea_need', $row);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'need',
                    'objectid' => $row->id,
                    'action' => 'add_need',
                    'result' => 'saved',
                    'payload' => ['uuid' => $row->uuid, 'component' => 'resources', 'after' => $fields],
                ]);
                return $DB->get_record('local_crea_need', ['id' => $row->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * Component of a project as it is now, or null when nothing was written yet.
     *
     * @param int $projectid
     * @param string $kind One of {@see self::KINDS}.
     * @return \stdClass|null With `data` (decoded content).
     */
    public static function component(int $projectid, string $kind): ?\stdClass {
        global $DB;
        $row = $DB->get_record('local_crea_component', ['projectid' => $projectid, 'kind' => $kind]);
        if (!$row) {
            return null;
        }
        $row->data = json_decode((string)$row->content, true) ?: [];
        return $row;
    }

    /**
     * The five pages of the presentation: key => text ('' while pending).
     *
     * @param int $projectid
     * @return string[]
     */
    public static function pages(int $projectid): array {
        $data = self::component($projectid, 'presentation')->data ?? [];
        $pages = [];
        foreach (self::PAGES as $page) {
            $pages[$page] = (string)($data[$page] ?? '');
        }
        return $pages;
    }

    /**
     * The general orientation of the guide ('' while pending).
     *
     * @param int $projectid
     * @return string
     */
    public static function orientation(int $projectid): string {
        return (string)(self::component($projectid, 'guide')->data['orientation'] ?? '');
    }

    /**
     * General resources of a project, in the order they were incorporated: never of a module.
     *
     * @param int $projectid
     * @param string|null $placement Only those of one use (the preview reads those of the presentation).
     * @return \stdClass[]
     */
    public static function resources(int $projectid, ?string $placement = null): array {
        global $DB;
        $params = ['projectid' => $projectid];
        $where = 'projectid = :projectid AND moduleid IS NULL';
        if ($placement !== null) {
            $where .= ' AND placement = :placement';
            $params['placement'] = $placement;
        }
        return array_values($DB->get_records_select('local_crea_need', $where, $params, 'timecreated, id'));
    }

    /**
     * The route of activities read from the modules of origin: titles and hours are never copied (P5).
     *
     * @param array[] $modules Modules as {@see module_service::read()} gives them.
     * @return array[] One per module: module (the array) and moments (moment => activities).
     */
    public static function route(array $modules): array {
        $route = [];
        foreach ($modules as $module) {
            $moments = [];
            foreach (activity_service::MOMENTS as $moment) {
                $moments[$moment] = $module['id'] ? activity_service::activities((int)$module['id'], $moment) : [];
            }
            $route[] = ['module' => $module, 'moments' => $moments];
        }
        return $route;
    }

    /**
     * What keeps a component from being validated (PA-C03-005B; S16 refuses the conformities while it is not
     * empty): the empty pages of the presentation; for the guide, the missing general orientation, the
     * activities without orientation, or no activity at all.
     *
     * @param int $projectid
     * @param string $kind presentation or guide.
     * @return array[] Each with code and, when it applies, page, module (number), moment and title.
     */
    public static function missing(int $projectid, string $kind): array {
        $out = [];
        if ($kind === 'presentation') {
            foreach (self::pages($projectid) as $page => $text) {
                if ($text === '') {
                    $out[] = ['code' => 'page', 'page' => $page];
                }
            }
            return $out;
        }
        if (self::orientation($projectid) === '') {
            $out[] = ['code' => 'orientation'];
        }
        $any = false;
        foreach (self::route(module_service::read($projectid)) as $entry) {
            foreach ($entry['moments'] as $moment => $activities) {
                foreach ($activities as $activity) {
                    $any = true;
                    if (trim((string)$activity->orientation) === '') {
                        $out[] = ['code' => 'activity', 'module' => $entry['module']['n'], 'moment' => $moment,
                            'title' => $activity->title];
                    }
                }
            }
        }
        if (!$any) {
            $out[] = ['code' => 'noactivities'];
        }
        return $out;
    }

    /**
     * The record of a component (P5 «Registro del componente»): its own edits and the changes of the
     * activities it depends on, and only those (P5 dependencies: route → presentation, orientations → guide).
     * A change elsewhere never enters it (PA-C03-006A).
     *
     * @param int $projectid
     * @param string $kind presentation or guide.
     * @return \stdClass[] Acts, most recent first, each with `data` (payload) and `change` (route, own or orientation).
     */
    public static function changes(int $projectid, string $kind): array {
        global $DB;
        $own = $kind === 'presentation' ? 'edit_presentation' : 'edit_guide';
        [$insql, $params] = $DB->get_in_or_equal(
            [$own, 'add_activity', 'edit_activity', 'edit_orientation'],
            SQL_PARAMS_NAMED
        );
        $acts = $DB->get_records_select(
            'local_crea_act',
            "projectid = :projectid AND objecttype IN ('module', 'component') AND action $insql",
            $params + ['projectid' => $projectid],
            'timecreated DESC, id DESC',
            '*',
            0,
            self::LOG_READ
        );
        $out = [];
        foreach ($acts as $act) {
            $data = json_decode((string)$act->payload, true) ?: [];
            $before = (array)($data['before'] ?? []);
            $after = (array)($data['after'] ?? []);
            if ($act->action === $own) {
                $change = 'own';
            } else if ($kind === 'presentation' && $act->action !== 'edit_orientation') {
                // The route reads title and hours: any other field leaves the presentation as it was.
                $route = fn(array $f) => [(string)($f['title'] ?? ''), (int)($f['hours'] ?? 0)];
                $change = $act->action === 'add_activity' || $route($before) !== $route($after) ? 'route' : null;
            } else if ($kind === 'guide') {
                $direct = $act->action === 'edit_orientation';
                $old = $direct ? (string)($data['before'] ?? '') : (string)($before['orientation'] ?? '');
                $new = $direct ? (string)($data['after'] ?? '') : (string)($after['orientation'] ?? '');
                $change = $old !== $new ? 'orientation' : null;
            } else {
                $change = null;
            }
            if ($change !== null) {
                $act->data = $data;
                $act->change = $change;
                $out[] = $act;
            }
        }
        return $out;
    }

    /**
     * Write one key of the own text of a component, creating its row with a stable identity the first time.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $kind
     * @param string $action
     * @param string $key
     * @param string $text
     * @return \stdClass
     */
    private static function save_text(
        int $projectid,
        int $expectedrevision,
        string $kind,
        string $action,
        string $key,
        string $text
    ): \stdClass {
        return project_guard::write(
            'edit_design',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($kind, $action, $key, $text) {
                global $DB;

                $now = time();
                $row = $DB->get_record('local_crea_component', ['projectid' => (int)$project->id, 'kind' => $kind]);
                $data = $row ? (json_decode((string)$row->content, true) ?: []) : [];
                $before = (string)($data[$key] ?? '');
                if ($before === $text) {
                    throw new rule_exception('designunchanged');
                }
                $data[$key] = $text;
                ksort($data);
                $content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($row) {
                    $DB->update_record('local_crea_component', (object)['id' => $row->id, 'content' => $content,
                        'timemodified' => $now]);
                } else {
                    $row = (object)['projectid' => (int)$project->id, 'uuid' => \core\uuid::generate(), 'kind' => $kind,
                        'content' => $content, 'version' => 0, 'timecreated' => $now, 'timemodified' => $now];
                    $row->id = (int)$DB->insert_record('local_crea_component', $row);
                }
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'component',
                    'objectid' => (int)$row->id,
                    'objectversion' => (int)$row->version,
                    'action' => $action,
                    'result' => 'saved',
                    'payload' => ['uuid' => $row->uuid, 'component' => $kind, 'key' => $key, 'before' => $before,
                        'after' => $text],
                ]);
                $row = $DB->get_record('local_crea_component', ['id' => $row->id], '*', MUST_EXIST);
                $row->data = $data;
                return $row;
            }
        );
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
