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

namespace local_crea\local\structure;

use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\design\module_service;
use local_crea\local\evidence\act_log;
use local_crea\local\evidence\snapshot;
use local_crea\local\project\project_guard;
use local_crea\local\validation\observation_service;
use local_crea\local\validation\validation_service;

/**
 * Change of structure with content (RF-C03-009, HU-C03-009, UI-C03-004, P6 «Estructura del curso»).
 *
 * The DI proposes names, hours, order, new and retired modules with the inventory and the impact on the
 * commitments; the designated supervisor authorises or rejects it with a reason (D5); the DI applies only a
 * current authorised proposal and then records the check of the associations. Each row of a proposal names the
 * identity it keeps: content, resources, observations and contributions travel with the module row, never with
 * its name or position. Applying keeps a fixed copy of the whole previous structure; retired modules stay in the
 * record; new ones are created empty, each on an essential objective of the adopted source that has no module
 * (S18-2). Moodle is never changed (RN-025).
 *
 * The proposal keeps the fingerprint of the content of every module (T1 «Concurrencia y estructura»): deciding or
 * applying on a design that changed since then does nothing but mark the proposal «Requiere reformulación»
 * (RN-023, PA-C03-009B).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure_service {
    /** @var string Kind of the decision of a change of structure (T1 «decision»). */
    public const KIND = 'structure';

    /** @var string[] States of a request in which no other proposal is accepted (P6 struct). */
    public const OPEN = ['pending', 'authorized', 'applied'];

    /** @var string[] All the states of a request, as P6 names them. */
    public const STATES = ['pending', 'authorized', 'rejected', 'reformulate', 'applied', 'checked'];

    /** @var int Longest text of a reason, an inventory or a record. */
    public const TEXT_MAX = 4000;

    /**
     * Last request of structure of a project, or null.
     *
     * @param int $projectid
     * @return \stdClass|null
     */
    public static function current(int $projectid): ?\stdClass {
        global $DB;
        $rows = $DB->get_records('local_crea_decision', ['projectid' => $projectid, 'kind' => self::KIND], 'id DESC', '*', 0, 1);
        return $rows ? reset($rows) : null;
    }

    /**
     * Requests of structure of a project, newest first.
     *
     * @param int $projectid
     * @return \stdClass[]
     */
    public static function requests(int $projectid): array {
        global $DB;
        return array_values($DB->get_records(
            'local_crea_decision',
            ['projectid' => $projectid, 'kind' => self::KIND],
            'id DESC'
        ));
    }

    /**
     * General impediment of the project (P6 impBlock): an applied structure whose associations nobody checked yet.
     * It keeps the final validation and the delivery (C06) from going ahead; the design stays editable.
     *
     * @param int $projectid
     * @return \stdClass|null The applied request.
     */
    public static function impediment(int $projectid): ?\stdClass {
        $current = self::current($projectid);
        return $current && $current->status === 'applied' ? $current : null;
    }

    /**
     * Number of the structure in force: 1 until the first change is applied (P6 «Estructura vigente: versión N»).
     *
     * @param int $projectid
     * @return int
     */
    public static function version(int $projectid): int {
        global $DB;
        return 1 + $DB->count_records('local_crea_version', ['objecttype' => 'structure', 'objectid' => $projectid]);
    }

    /**
     * Copies of the previous structures, newest first, with their decoded content.
     *
     * @param int $projectid
     * @return array[] version (row) and content (array).
     */
    public static function history(int $projectid): array {
        global $DB;
        $out = [];
        foreach (
            $DB->get_records(
                'local_crea_version',
                ['objecttype' => 'structure', 'objectid' => $projectid],
                'version DESC'
            ) as $version
        ) {
            $out[] = ['version' => $version, 'content' => (array)snapshot::content($version)];
        }
        return $out;
    }

    /**
     * Code of a request as P6 shows it: EST-024-01 (the digits of the code of the project and its number).
     *
     * @param \stdClass $request Row of local_crea_decision.
     * @return string
     */
    public static function code(\stdClass $request): string {
        $payload = self::payload($request);
        $number = (int)($payload['number'] ?? 0);
        return 'EST-' . self::project_digits((int)$request->projectid) . '-' . str_pad((string)$number, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Decoded payload of a request.
     *
     * @param \stdClass $request
     * @return array
     */
    public static function payload(\stdClass $request): array {
        return (array)json_decode((string)$request->payload, true);
    }

    /**
     * Total of academic hours the structure must keep, in hundredths (RN-015): the one of the adopted source, or,
     * when an intact source does not state it, the sum of the active modules. CREA never changes it by itself.
     *
     * @param int $projectid
     * @return int
     * @throws rule_exception sourcedamaged when the adopted copy no longer matches its fingerprint.
     */
    public static function total(int $projectid): int {
        $adopted = cur::adopted($projectid);
        if ($adopted) {
            // A damaged source is never replaced by the sum of the modules: the read throws sourcedamaged and the
            // proposal, the decision and the application are refused (S9-10; Codex S16–S18 H6).
            $hours = trim((string)(cur::model($adopted)['hours'] ?? ''));
            $value = $hours !== '' ? unformat_float(str_replace(' ', '', $hours), true) : false;
            if ($value !== false && $value !== null && $value > 0) {
                return (int)round($value * 100);
            }
        }
        $sum = 0;
        foreach (module_service::modules($projectid) as $module) {
            $sum += (int)$module->hours;
        }
        return $sum;
    }

    /**
     * Essential objectives of the adopted source that no active module takes: the only curricular support of a new
     * module (S18-2, RN-015).
     *
     * @param int $projectid
     * @return \stdClass[] uuid => objective.
     */
    public static function free_objectives(int $projectid): array {
        $adopted = cur::adopted($projectid);
        if (!$adopted) {
            return [];
        }
        $taken = array_flip(array_map(fn($m) => (string)$m->objectiveuuid, module_service::modules($projectid)));
        $out = [];
        foreach (cur::objectives((int)$adopted->id) as $objective) {
            if ((int)$objective->essential && !isset($taken[(string)$objective->uuid])) {
                $out[(string)$objective->uuid] = $objective;
            }
        }
        return $out;
    }

    /**
     * Fingerprint of the design a proposal is based on: the SHA-256 of the content of every active module, by UUID
     * (T1 «mapa uuid → versión»). Any edit, presentation or change of order changes it.
     *
     * @param int $projectid
     * @return string[]
     */
    public static function signature(int $projectid): array {
        $out = [];
        foreach (module_service::modules($projectid) as $module) {
            $out[(string)$module->uuid] = (string)validation_service::module_state($module)['sha256'];
        }
        ksort($out);
        return $out;
    }

    /**
     * Modules whose design changed since a proposal (P6 «El diseño cambió después de…»).
     *
     * @param \stdClass $request
     * @return string[] UUIDs of the modules that changed, were added or left.
     */
    public static function changed_since(\stdClass $request): array {
        $before = (array)(self::payload($request)['signature'] ?? []);
        $now = self::signature((int)$request->projectid);
        $out = [];
        foreach ($before + $now as $uuid => $unused) {
            if (($before[$uuid] ?? null) !== ($now[$uuid] ?? null)) {
                $out[] = (string)$uuid;
            }
        }
        return $out;
    }

    /**
     * Check and normalise the rows of a proposal (P6 crea-save-struct, PA-C03-009B). Every active module is the
     * origin of exactly one row; a new row takes a free essential objective; the modules that stay need a name,
     * hours above 0 and distinct positions from 1; the hours add up to the curricular total; something changes.
     *
     * @param int $projectid
     * @param array[] $rows origin (module UUID or «new»), objective (UUID, for a new row), title, hours (hundredths),
     *        position, retire (bool).
     * @return array[] Normalised rows: origin, objective, title, hours, position (0 when retired), retire, from (position
     *         today, 0 for a new row) and label («Módulo 2 · Name» today).
     * @throws rule_exception structdup, structmissing, structorigin, structobjective, structempty, structrow,
     *         structposition, structtotal or structsame.
     */
    public static function check_rows(int $projectid, array $rows): array {
        $modules = [];
        foreach (module_service::modules($projectid) as $i => $module) {
            $modules[(string)$module->uuid] = ['row' => $module, 'n' => $i + 1];
        }
        $free = self::free_objectives($projectid);
        $seen = [];
        $objectives = [];
        $out = [];
        foreach ($rows as $row) {
            $origin = (string)($row['origin'] ?? '');
            $title = trim(clean_param((string)($row['title'] ?? ''), PARAM_TEXT));
            $hours = isset($row['hours']) && $row['hours'] !== '' && $row['hours'] !== null ? (int)$row['hours'] : null;
            $position = (int)($row['position'] ?? 0);
            $retire = !empty($row['retire']);
            if ($origin === 'new') {
                if ($title === '' && $hours === null) {
                    // An empty new row is no row (P6).
                    continue;
                }
                $objective = (string)($row['objective'] ?? '');
                if (!isset($free[$objective]) || isset($objectives[$objective])) {
                    throw new rule_exception('structobjective');
                }
                $objectives[$objective] = true;
                $out[] = ['origin' => 'new', 'objective' => $objective, 'title' => $title, 'hours' => $hours,
                    'position' => $position, 'retire' => false, 'from' => 0, 'label' => ''];
                continue;
            }
            if (!isset($modules[$origin])) {
                throw new rule_exception('structorigin');
            }
            if (isset($seen[$origin])) {
                // Each identity is kept once: its content, resources and observations are never duplicated.
                throw new rule_exception('structdup', self::label($modules[$origin]));
            }
            $seen[$origin] = true;
            $module = $modules[$origin]['row'];
            if ($retire) {
                // A retired module keeps its name and hours in the record (P6).
                $out[] = ['origin' => $origin, 'objective' => (string)$module->objectiveuuid, 'title' => (string)$module->title,
                    'hours' => $module->hours !== null ? (int)$module->hours : null, 'position' => 0, 'retire' => true,
                    'from' => $modules[$origin]['n'], 'label' => self::label($modules[$origin])];
                continue;
            }
            $out[] = ['origin' => $origin, 'objective' => (string)$module->objectiveuuid, 'title' => $title, 'hours' => $hours,
                'position' => $position, 'retire' => false, 'from' => $modules[$origin]['n'],
                'label' => self::label($modules[$origin])];
        }
        $missing = array_diff_key($modules, $seen);
        if ($missing) {
            throw new rule_exception('structmissing', implode(', ', array_map([self::class, 'label'], $missing)));
        }
        $kept = array_values(array_filter($out, fn($r) => !$r['retire']));
        if (!$kept) {
            throw new rule_exception('structempty');
        }
        foreach ($kept as $r) {
            if ($r['title'] === '' || $r['hours'] === null || $r['hours'] <= 0 || \core_text::strlen($r['title']) > 255) {
                throw new rule_exception('structrow');
            }
        }
        $positions = array_column($kept, 'position');
        sort($positions);
        if ($positions !== range(1, count($kept))) {
            throw new rule_exception('structposition', count($kept));
        }
        $sum = array_sum(array_column($kept, 'hours'));
        $total = self::total($projectid);
        if ($sum !== $total) {
            throw new rule_exception('structtotal', (object)['sum' => self::hours($sum), 'total' => self::hours($total)]);
        }
        $same = count($kept) === count($modules);
        foreach ($kept as $r) {
            $m = $modules[$r['origin']] ?? null;
            if (
                !$m || $m['n'] !== $r['position'] || (string)$m['row']->title !== $r['title']
                    || (int)$m['row']->hours !== $r['hours']
            ) {
                $same = false;
            }
        }
        if ($same) {
            throw new rule_exception('structsame');
        }
        return $out;
    }

    /**
     * The DI proposes a change of structure (P6 struct_form). Only one open request at a time (RN-023).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param array[] $rows See {@see self::check_rows()}.
     * @param string $reason Reason and support in the adopted curricular version.
     * @param string $inventory Inventory and treatment of content, resources, observations and Moodle associations.
     * @param string $impact Impact on commitments and availability.
     * @return \stdClass The request.
     */
    public static function propose(
        int $projectid,
        int $expectedrevision,
        array $rows,
        string $reason,
        string $inventory,
        string $impact
    ): \stdClass {
        $reason = self::text($reason);
        $inventory = self::text($inventory);
        $impact = self::text($impact);
        return project_guard::write(
            'apply_structure',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($rows, $reason, $inventory, $impact) {
                global $DB;

                $current = self::current((int)$project->id);
                if ($current && in_array($current->status, self::OPEN, true)) {
                    throw new rule_exception('structopen', self::code($current));
                }
                $rows = self::check_rows((int)$project->id, $rows);
                $now = time();
                $number = $DB->count_records('local_crea_decision', ['projectid' => $project->id, 'kind' => self::KIND]) + 1;
                $payload = ['number' => $number, 'structure' => self::version((int)$project->id), 'rows' => $rows,
                    'inventory' => $inventory, 'impact' => $impact, 'signature' => self::signature((int)$project->id),
                    'total' => self::total((int)$project->id)];
                $id = (int)$DB->insert_record('local_crea_decision', (object)[
                    'projectid' => $project->id,
                    'kind' => self::KIND,
                    'proposerid' => $grant->userid,
                    'reason' => $reason,
                    'targetdate' => 0,
                    'status' => 'pending',
                    'decidedby' => 0,
                    'timedecided' => 0,
                    'replacedby' => 0,
                    'baserevision' => (int)$project->revision,
                    'payload' => json_encode($payload),
                    'usermodified' => $grant->userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                if ($current && $current->status === 'reformulate') {
                    // The proposal that had to be reformulated points to the one that replaces it.
                    $DB->set_field('local_crea_decision', 'replacedby', $id, ['id' => $current->id]);
                }
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => $id,
                    'objectversion' => (int)$payload['structure'],
                    'action' => 'request',
                    'result' => self::KIND,
                    'reason' => $reason,
                    'payload' => $payload,
                ]);
                return $DB->get_record('local_crea_decision', ['id' => $id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * The designated supervisor authorises or rejects a pending proposal with a reason (D5, P6 struct_decide). On a
     * design that changed since the proposal nothing is authorised: the proposal requires reformulation (RN-023).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $requestid
     * @param bool $authorize
     * @param string $reason Reason and conditions.
     * @return \stdClass The request after the decision (status authorized, rejected or reformulate).
     */
    public static function decide(
        int $projectid,
        int $expectedrevision,
        int $requestid,
        bool $authorize,
        string $reason
    ): \stdClass {
        $reason = self::text($reason);
        return project_guard::write(
            'authorize_structure',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($requestid, $authorize, $reason) {
                global $DB;

                $request = self::request((int)$project->id, $requestid);
                if ($request->status !== 'pending') {
                    throw new rule_exception('notpending');
                }
                if ($authorize) {
                    // Nothing is authorised on a damaged source (Codex S16–S18 H6); a rejection stays possible.
                    self::total((int)$project->id);
                }
                $changed = self::changed_since($request);
                $status = $changed ? 'reformulate' : ($authorize ? 'authorized' : 'rejected');
                return self::resolve($grant, $request, $status, $changed ? '' : $reason, 'decide', ['changed' => $changed,
                    'asked' => $authorize ? 'authorized' : 'rejected', 'note' => $reason]);
            }
        );
    }

    /**
     * The DI applies the authorised proposal (P6 struct_apply): the previous structure is kept whole as a fixed copy;
     * modules keep their identity, content and observations and take their new order, name and hours; retired ones
     * leave the active design and stay in the record; new ones are created empty. Modules whose order, name or hours
     * changed and the presentation, the assessment system and the guide need a new review. On a design that changed
     * since the proposal nothing is applied (RN-023).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $requestid
     * @param string $record Record of the application and of the treatment of the retired content.
     * @return \stdClass The request after the act (status applied or reformulate).
     */
    public static function apply(int $projectid, int $expectedrevision, int $requestid, string $record): \stdClass {
        $record = self::text($record);
        return project_guard::write(
            'apply_structure',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($requestid, $record) {
                global $DB;

                $request = self::request((int)$project->id, $requestid);
                if ($request->status !== 'authorized') {
                    throw new rule_exception('notpending');
                }
                $changed = self::changed_since($request);
                if ($changed) {
                    return self::resolve($grant, $request, 'reformulate', '', 'apply', ['changed' => $changed]);
                }
                $payload = self::payload($request);
                $total = self::total((int)$project->id);
                if ($total !== (int)($payload['total'] ?? $total)) {
                    // The curricular total changed since the proposal (a new source was adopted): reformulate (RN-015).
                    return self::resolve($grant, $request, 'reformulate', '', 'apply', ['changed' => [], 'total' => $total]);
                }
                $rows = (array)$payload['rows'];
                $before = module_service::modules((int)$project->id);
                $byuuid = [];
                foreach ($before as $i => $module) {
                    $byuuid[(string)$module->uuid] = ['row' => $module, 'n' => $i + 1];
                }
                // The new rows must still have their curricular support (the source may have changed since).
                $free = self::free_objectives((int)$project->id);
                foreach ($rows as $row) {
                    if ($row['origin'] === 'new' && !isset($free[$row['objective']])) {
                        return self::resolve($grant, $request, 'reformulate', '', 'apply', ['changed' => [],
                            'objective' => (string)$row['objective']]);
                    }
                }
                $structure = self::version((int)$project->id);
                // 1. The whole previous structure, as a fixed copy (P6 «copia íntegra»).
                $destinations = [];
                foreach ($rows as $row) {
                    if ($row['origin'] !== 'new') {
                        $destinations[$row['origin']] = $row['retire'] ? 0 : (int)$row['position'];
                    }
                }
                $modules = [];
                foreach ($before as $i => $module) {
                    $state = validation_service::module_state($module);
                    $modules[] = [
                        'n' => $i + 1,
                        'uuid' => (string)$module->uuid,
                        'objective' => (string)$module->objectiveuuid,
                        'title' => (string)$module->title,
                        'hours' => $module->hours !== null ? (int)$module->hours : null,
                        'typology' => (string)$module->typology,
                        'version' => $state['version'] ? (int)$state['version']->version : 0,
                        'versionid' => $state['version'] ? (int)$state['version']->id : 0,
                        'status' => (string)$state['status'],
                        'conformities' => array_map(fn($act) => (int)$act->id, $state['conf']),
                        'observations' => array_map(
                            fn($code) => (string)$code,
                            observation_service::blocks('module', (int)$module->id)
                        ),
                        'design' => validation_service::module_content($module),
                        'destination' => $destinations[(string)$module->uuid] ?? 0,
                    ];
                }
                $copy = snapshot::present($grant, 'structure', (int)$project->id, ['structure' => $structure,
                    'request' => self::code($request), 'modules' => $modules], 'structure');
                // The copy is the antecedent from the start: the structure in force is the one applied now.
                $DB->set_field('local_crea_version', 'status', 'superseded', ['id' => $copy->id]);
                // 2. The new structure: same identities, new order, names and hours.
                $now = time();
                $map = [];
                foreach ($rows as $row) {
                    if ($row['origin'] === 'new') {
                        $objective = $free[$row['objective']];
                        $uuid = \core\uuid::generate();
                        $id = (int)$DB->insert_record('local_crea_module', (object)[
                            'projectid' => $project->id,
                            'uuid' => $uuid,
                            'objectiveuuid' => (string)$objective->uuid,
                            'sortorder' => (int)$row['position'],
                            'title' => $row['title'],
                            'typology' => module_service::typology_of($objective->cognitive, (int)$row['position']),
                            'hours' => (int)$row['hours'],
                            'status' => 'active',
                            'version' => 0,
                            'timecreated' => $now,
                            'timemodified' => $now,
                        ]);
                        $map[$uuid] = ['from' => 0, 'to' => (int)$row['position'], 'kind' => 'added'];
                        self::module_act($grant, $id, 'added', $request, ['module' => $uuid, 'to' => (int)$row['position'],
                            'objective' => (string)$objective->uuid]);
                        continue;
                    }
                    $old = $byuuid[$row['origin']];
                    $module = $old['row'];
                    if ($row['retire']) {
                        $DB->update_record('local_crea_module', (object)['id' => $module->id, 'status' => 'retired',
                            'timemodified' => $now]);
                        $map[$row['origin']] = ['from' => $old['n'], 'to' => 0, 'kind' => 'retired'];
                        self::module_act($grant, (int)$module->id, 'retired', $request, ['module' => $row['origin'],
                            'from' => $old['n']]);
                        self::remap($grant, $request, $module, $old['n'], 0);
                        continue;
                    }
                    $moved = $old['n'] !== (int)$row['position'] || (string)$module->title !== $row['title']
                        || (int)$module->hours !== (int)$row['hours'];
                    $DB->update_record('local_crea_module', (object)['id' => $module->id, 'sortorder' => (int)$row['position'],
                        'title' => $row['title'], 'hours' => (int)$row['hours'], 'timemodified' => $now]);
                    $map[$row['origin']] = ['from' => $old['n'], 'to' => (int)$row['position'],
                        'kind' => $moved ? 'changed' : 'kept'];
                    if ($moved) {
                        self::module_act($grant, (int)$module->id, 'changed', $request, ['module' => $row['origin'],
                            'from' => $old['n'], 'to' => (int)$row['position'], 'title' => [(string)$module->title, $row['title']],
                            'hours' => [(int)$module->hours, (int)$row['hours']]]);
                        if ($old['n'] !== (int)$row['position']) {
                            self::remap($grant, $request, $module, $old['n'], (int)$row['position']);
                        }
                    }
                }
                // 3. The decision: applied, with the copy and the map; the general impediment opens until the check.
                $applied = ['by' => $grant->userid, 'at' => $now, 'record' => $record, 'copy' => (int)$copy->id,
                    'map' => $map, 'structure' => $structure + 1];
                $DB->update_record('local_crea_decision', (object)['id' => $request->id, 'status' => 'applied',
                    'payload' => json_encode($payload + ['applied' => $applied]), 'usermodified' => $grant->userid,
                    'timemodified' => $now]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => (int)$request->id,
                    'objectversion' => $structure + 1,
                    'action' => 'apply',
                    'result' => self::KIND,
                    'reason' => $record,
                    'payload' => ['copy' => (int)$copy->id, 'sha256' => (string)$copy->sha256, 'map' => $map],
                ]);
                return $DB->get_record('local_crea_decision', ['id' => $request->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * The DI records the check of the associations after the change (P6 struct_check): it closes the general
     * impediment. It is not an approved design, nor a built course, nor the final validation.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $requestid
     * @param string $record Later inventory, associations verified and discrepancies solved.
     * @return \stdClass The request (status checked).
     */
    public static function check(int $projectid, int $expectedrevision, int $requestid, string $record): \stdClass {
        $record = self::text($record);
        return project_guard::write(
            'apply_structure',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($requestid, $record) {
                global $DB;

                $request = self::request((int)$project->id, $requestid);
                if ($request->status !== 'applied') {
                    throw new rule_exception('notpending');
                }
                $payload = self::payload($request);
                $payload['checked'] = ['by' => $grant->userid, 'at' => time(), 'record' => $record];
                $DB->update_record('local_crea_decision', (object)['id' => $request->id, 'status' => 'checked',
                    'payload' => json_encode($payload), 'usermodified' => $grant->userid, 'timemodified' => time()]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => (int)$request->id,
                    'objectversion' => (int)($payload['applied']['structure'] ?? self::version((int)$project->id)),
                    'action' => 'check',
                    'result' => self::KIND,
                    'reason' => $record,
                ]);
                return $DB->get_record('local_crea_decision', ['id' => $request->id], '*', MUST_EXIST);
            }
        );
    }

    /**
     * Expected impact of a proposal, as P6 lists it before deciding and before applying (structImpacts).
     *
     * @param \stdClass $request
     * @return array[] kind (new, kept, moved, retired, matrix, components, impediment) and data for its string.
     */
    public static function impacts(\stdClass $request): array {
        $payload = self::payload($request);
        $rows = (array)($payload['rows'] ?? []);
        $modules = [];
        foreach (module_service::modules((int)$request->projectid) as $i => $module) {
            $modules[(string)$module->uuid] = ['row' => $module, 'n' => $i + 1];
        }
        $kept = array_values(array_filter($rows, fn($r) => !$r['retire']));
        usort($kept, fn($a, $b) => $a['position'] <=> $b['position']);
        $out = [];
        foreach ($kept as $r) {
            if ($r['origin'] === 'new') {
                $out[] = ['kind' => 'new', 'a' => ['n' => $r['position'], 'title' => $r['title'],
                    'hours' => self::hours($r['hours'])]];
                continue;
            }
            $m = $modules[$r['origin']] ?? null;
            if (!$m) {
                continue;
            }
            $blocks = observation_service::blocks('module', (int)$m['row']->id);
            $moved = $m['n'] !== (int)$r['position'] || (string)$m['row']->title !== $r['title']
                || (int)$m['row']->hours !== (int)$r['hours'];
            $out[] = ['kind' => $moved ? 'moved' : 'kept', 'a' => ['n' => $m['n'], 'title' => (string)$m['row']->title,
                'to' => (int)$r['position'], 'newtitle' => $r['title'], 'hours' => self::hours((int)$r['hours']),
                'blocks' => implode(', ', $blocks)]];
        }
        foreach ($rows as $r) {
            if ($r['retire'] && isset($modules[$r['origin']])) {
                $m = $modules[$r['origin']];
                $out[] = ['kind' => 'retired', 'a' => ['n' => $m['n'], 'title' => (string)$m['row']->title]];
            }
        }
        $out[] = ['kind' => 'matrix', 'a' => null];
        $out[] = ['kind' => 'components', 'a' => null];
        $out[] = ['kind' => 'impediment', 'a' => null];
        return $out;
    }

    /**
     * Hours in hundredths as text («48», «12,5»).
     *
     * @param int|null $hundredths
     * @return string
     */
    public static function hours(?int $hundredths): string {
        return $hundredths === null ? '—' : format_float($hundredths / 100, 2, true, true);
    }

    /**
     * Close a request with an act: decided, rejected or requiring reformulation.
     *
     * @param grant $grant
     * @param \stdClass $request
     * @param string $status
     * @param string $reason
     * @param string $action decide or apply (the act that found it).
     * @param array $data For the payload of the act.
     * @return \stdClass
     */
    private static function resolve(
        grant $grant,
        \stdClass $request,
        string $status,
        string $reason,
        string $action,
        array $data
    ): \stdClass {
        global $DB;
        $now = time();
        $payload = self::payload($request);
        if ($action === 'decide') {
            $payload['decision'] = ['by' => $grant->userid, 'at' => $now, 'status' => $status, 'note' => $data['note']];
        } else {
            $payload['lapsed'] = ['by' => $grant->userid, 'at' => $now];
        }
        $payload['changed'] = $data['changed'];
        if (isset($data['total'])) {
            $payload['lapsedtotal'] = (int)$data['total'];
        }
        $update = (object)['id' => $request->id, 'status' => $status, 'payload' => json_encode($payload),
            'usermodified' => $grant->userid, 'timemodified' => $now];
        if ($action === 'decide') {
            $update->decidedby = $grant->userid;
            $update->timedecided = $now;
            $update->conditions = $reason !== '' ? $reason : null;
        }
        $DB->update_record('local_crea_decision', $update);
        act_log::record($grant->act_fields() + [
            'objecttype' => 'decision',
            'objectid' => (int)$request->id,
            'objectversion' => (int)($payload['structure'] ?? 1),
            'action' => $status === 'reformulate' ? 'reformulate' : 'decide',
            'result' => $status,
            'reason' => $action === 'decide' ? (string)$data['note'] : null,
            'payload' => $data + ['kind' => self::KIND, 'found' => $action],
        ]);
        return $DB->get_record('local_crea_decision', ['id' => $request->id], '*', MUST_EXIST);
    }

    /**
     * Act on a module that a change of structure touched: it marks the change for the next presentation (S18-4).
     *
     * @param grant $grant
     * @param int $moduleid
     * @param string $result added, changed or retired.
     * @param \stdClass $request
     * @param array $payload
     */
    private static function module_act(grant $grant, int $moduleid, string $result, \stdClass $request, array $payload): void {
        act_log::record($grant->act_fields() + [
            'objecttype' => 'module',
            'objectid' => $moduleid,
            'action' => 'restructure',
            'result' => $result,
            'reason' => self::code($request),
            'payload' => $payload + ['request' => (int)$request->id],
        ]);
    }

    /**
     * The observations of a module that moved or left keep their identity and their object; their history says so
     * (P6 «Bloqueo conservado tras EST…»).
     *
     * @param grant $grant
     * @param \stdClass $request
     * @param \stdClass $module
     * @param int $from Previous position.
     * @param int $to New position, 0 when retired.
     */
    private static function remap(grant $grant, \stdClass $request, \stdClass $module, int $from, int $to): void {
        global $DB;
        // Verified ones too: the whole history of the module says where it went (control-calidad S18).
        $rows = $DB->get_records('local_crea_observation', ['objecttype' => 'module', 'objectid' => $module->id], 'id');
        foreach ($rows as $obs) {
            act_log::record($grant->act_fields() + [
                'objecttype' => 'observation',
                'objectid' => (int)$obs->id,
                'objectversion' => (int)$obs->version,
                'action' => 'remap',
                'result' => $to ? 'moved' : 'retired',
                'reason' => self::code($request),
                'payload' => ['from' => $from, 'to' => $to, 'request' => (int)$request->id],
            ]);
        }
    }

    /**
     * A request of structure of the project.
     *
     * @param int $projectid
     * @param int $requestid
     * @return \stdClass
     */
    private static function request(int $projectid, int $requestid): \stdClass {
        global $DB;
        $request = $DB->get_record('local_crea_decision', ['id' => $requestid, 'projectid' => $projectid, 'kind' => self::KIND]);
        if (!$request) {
            throw new \local_crea\local\access\access_denied();
        }
        return $request;
    }

    /**
     * Required text of an act.
     *
     * @param string $value
     * @return string
     */
    private static function text(string $value): string {
        $value = trim(clean_param($value, PARAM_TEXT));
        if ($value === '') {
            throw new rule_exception('reasonrequired');
        }
        if (\core_text::strlen($value) > self::TEXT_MAX) {
            throw new rule_exception('notetoolong');
        }
        return $value;
    }

    /**
     * «Módulo 2 · Name» of a module of {@see self::check_rows()}.
     *
     * @param array $m
     * @return string
     */
    private static function label(array $m): string {
        return get_string('ficha_module_n', 'local_crea', $m['n']) . ' · ' . (string)$m['row']->title;
    }

    /**
     * Digits of the code of a project, three at least («024»).
     *
     * @param int $projectid
     * @return string
     */
    private static function project_digits(int $projectid): string {
        global $DB;
        $digits = preg_replace('/[^0-9]/', '', (string)$DB->get_field('local_crea_project', 'code', ['id' => $projectid]));
        return str_pad($digits !== '' ? $digits : (string)$projectid, 3, '0', STR_PAD_LEFT);
    }
}
