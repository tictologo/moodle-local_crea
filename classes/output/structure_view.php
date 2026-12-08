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

namespace local_crea\output;

use local_crea\local\access\access_service;
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\structure\structure_service as st;

/**
 * «Estructura del curso» of a project (P6 struct_panel and struct_hist, RF-C03-009, UI-C03-004): the structure in
 * force with the identity of each module, the current request with its rows, decision, application and check, the
 * retired modules kept in the record, the copies of the previous structures and who acts now (D5).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure_view {
    /** @var string[] State of a request => class of its label (P6 reqCtx). */
    private const CLS = ['pending' => 'warn', 'authorized' => 'ok', 'rejected' => 'bad', 'reformulate' => 'bad',
        'applied' => 'warn', 'checked' => 'ok'];

    /** @var \stdClass */
    private \stdClass $project;

    /** @var array Row of the project (people). */
    private array $row;

    /** @var validation_view */
    private validation_view $validation;

    /** @var int */
    private int $userid;

    /** @var string[] Names read once. */
    private array $names = [];

    /**
     * Constructor.
     *
     * @param \stdClass $project
     * @param array $row Row of the project as {@see project_rows::export()} gives it.
     * @param validation_view $validation
     * @param int $userid
     */
    public function __construct(\stdClass $project, array $row, validation_view $validation, int $userid) {
        $this->project = $project;
        $this->row = $row;
        $this->validation = $validation;
        $this->userid = $userid;
    }

    /**
     * What the person may do now on the structure.
     *
     * @return array propose, decide, apply, check (bool) and request (row or null).
     */
    public function acts(): array {
        $pid = (int)$this->project->id;
        $request = st::current($pid);
        $status = $request ? (string)$request->status : '';
        $di = access_service::can('apply_structure', $pid, 0, $this->userid);
        return [
            'request' => $request,
            'propose' => $di && !in_array($status, st::OPEN, true),
            'decide' => $status === 'pending' && access_service::can('authorize_structure', $pid, 0, $this->userid),
            'apply' => $di && $status === 'authorized',
            'check' => $di && $status === 'applied',
        ];
    }

    /**
     * Whether the person has something to do on the structure (badge of the button in the head).
     *
     * @return bool
     */
    public function pending_for_me(): bool {
        $acts = $this->acts();
        return $acts['decide'] || $acts['apply'] || $acts['check'];
    }

    /**
     * Context of local_crea/structure_panel.
     *
     * @param array[] $modules Modules of the ficha.
     * @param \moodle_url $histurl Link to the copies of the previous structures.
     * @return array
     */
    public function panel(array $modules, \moodle_url $histurl): array {
        $pid = (int)$this->project->id;
        $acts = $this->acts();
        $request = $acts['request'];
        $mods = [];
        $sum = 0;
        foreach ($modules as $m) {
            if (!$m['id']) {
                continue;
            }
            $state = $this->validation->design_state($m);
            $mstate = $this->validation->module_state($m);
            $sum += (int)$m['hours'];
            $mods[] = ['n' => $m['n'], 'title' => (string)$m['title'], 'id' => self::identity($m['key']),
                'hours' => st::hours($m['hours']),
                'design' => get_string('design_state_' . $state, 'local_crea') . ' · v' . ($mstate ? (int)$mstate['number'] : 1),
                'cls' => ['ok' => 'ok', 'rev' => 'warn', 'chg' => 'warn', 'dev' => 'warn', 'none' => ''][$state]];
        }
        $adopted = cur::adopted($pid);
        $buttons = [];
        if ($acts['propose']) {
            $buttons[] = ['label' => get_string('struct_propose', 'local_crea'), 'action' => 'local_crea-structure',
                'primary' => true, 'request' => 0];
        }
        if ($acts['decide']) {
            $buttons[] = ['label' => get_string('struct_decide', 'local_crea'), 'action' => 'local_crea-sdecide',
                'primary' => true, 'request' => (int)$request->id];
        }
        if ($acts['apply']) {
            $buttons[] = ['label' => get_string('struct_apply', 'local_crea'), 'action' => 'local_crea-sapply',
                'primary' => true, 'request' => (int)$request->id];
        }
        if ($acts['check']) {
            $buttons[] = ['label' => get_string('struct_check', 'local_crea'), 'action' => 'local_crea-scheck',
                'primary' => true, 'request' => (int)$request->id];
        }
        return [
            'mods' => $mods,
            'hasmods' => (bool)$mods,
            'total' => st::hours($sum),
            'curr' => get_string('struct_curr', 'local_crea', (object)['total' => $this->total($pid),
                'source' => $adopted ? get_string('ficha_source_version', 'local_crea', (int)$adopted->version)
                    : get_string('ficha_source_none', 'local_crea'), 'sver' => st::version($pid)]),
            'req' => $request ? $this->request($request) : null,
            'impediment' => $this->impediment(),
            'retired' => $this->retired(),
            'why' => $this->why($acts),
            'histurl' => $histurl->out(false),
            'buttons' => $buttons,
            'hasbuttons' => (bool)$buttons,
        ];
    }

    /**
     * General impediment while the associations of an applied structure are not checked (P6 impBlock), or null.
     *
     * @return array|null tone, title, text, who.
     */
    public function impediment(): ?array {
        $request = st::impediment((int)$this->project->id);
        if (!$request) {
            return null;
        }
        return ['tone' => 'danger', 'title' => get_string('struct_imp_title', 'local_crea', st::code($request)),
            'text' => get_string('struct_imp_text', 'local_crea'),
            'who' => get_string('struct_imp_who', 'local_crea', $this->row['di'] ?: get_string('tobeassigned', 'local_crea'))];
    }

    /**
     * A request as P6 shows it (reqCtx): rows, reasons, decision, application and check.
     *
     * @param \stdClass $request
     * @return array
     */
    public function request(\stdClass $request): array {
        $payload = st::payload($request);
        $rows = (array)($payload['rows'] ?? []);
        usort($rows, fn($a, $b) => [(int)$a['retire'], (int)$a['position']] <=> [(int)$b['retire'], (int)$b['position']]);
        $out = [];
        foreach ($rows as $r) {
            $new = $r['origin'] === 'new';
            $out[] = [
                'o' => $new ? get_string('struct_new_empty', 'local_crea') : (string)$r['label'],
                't' => $r['retire'] ? '—' : (int)$r['position'] . '. ' . $r['title'],
                'h' => $r['retire'] ? '—' : get_string('struct_h', 'local_crea', st::hours((int)$r['hours'])),
                'x' => get_string($new ? 'struct_x_new' : ($r['retire'] ? 'struct_x_retire' : 'struct_x_keep'), 'local_crea'),
            ];
        }
        $status = (string)$request->status;
        $dec = get_string('struct_dec_pending', 'local_crea', $this->validation->who('ped'));
        if (!empty($payload['decision'])) {
            $d = $payload['decision'];
            $dec = get_string('struct_st_' . $d['status'], 'local_crea') . ' · ' . $this->name((int)$d['by']) . ' · '
                . validation_view::date((int)$d['at']) . ' · '
                . ($d['status'] === 'reformulate' ? $this->changed($payload) : (string)$d['note']);
        } else if ($status === 'reformulate') {
            $dec = get_string('struct_st_reformulate', 'local_crea') . ' · ' . $this->changed($payload);
        }
        $applied = !empty($payload['applied']) ? $this->name((int)$payload['applied']['by']) . ' · '
            . validation_view::date((int)$payload['applied']['at']) . ' · ' . (string)$payload['applied']['record'] : null;
        $checked = !empty($payload['checked']) ? $this->name((int)$payload['checked']['by']) . ' · '
            . validation_view::date((int)$payload['checked']['at']) . ' · ' . (string)$payload['checked']['record'] : null;
        return [
            'id' => st::code($request),
            'requestid' => (int)$request->id,
            'state' => get_string('struct_st_' . $status, 'local_crea'),
            'cls' => self::CLS[$status] ?? '',
            'rows' => $out,
            'reason' => (string)$request->reason,
            'inventory' => (string)($payload['inventory'] ?? ''),
            'impact' => (string)($payload['impact'] ?? ''),
            'by' => $this->name((int)$request->proposerid),
            'at' => validation_view::date((int)$request->timecreated),
            'dec' => $dec,
            'applied' => $applied,
            'checked' => $checked,
        ];
    }

    /**
     * Expected impact of a request as text (P6 structImpacts).
     *
     * @param \stdClass $request
     * @return string[]
     */
    public function impacts(\stdClass $request): array {
        $out = [];
        foreach (st::impacts($request) as $impact) {
            $a = $impact['a'];
            if ($impact['kind'] === 'moved' || $impact['kind'] === 'kept') {
                $text = get_string('struct_i_' . $impact['kind'], 'local_crea', (object)$a);
                if ($a['blocks'] !== '') {
                    $text .= ' ' . get_string('struct_i_blocks', 'local_crea', $a['blocks']);
                }
                $out[] = $text;
                continue;
            }
            $out[] = get_string('struct_i_' . $impact['kind'], 'local_crea', $a ? (object)$a : null);
        }
        return $out;
    }

    /**
     * Context of local_crea/structure_history: the copies of the previous structures (P6 struct_hist).
     *
     * @param \moodle_url $panelurl
     * @return array
     */
    public function history(\moodle_url $panelurl): array {
        global $DB;

        $vers = [];
        foreach (st::history((int)$this->project->id) as $entry) {
            $version = $entry['version'];
            $content = $entry['content'];
            $mods = [];
            foreach ((array)($content['modules'] ?? []) as $m) {
                $mods[] = [
                    'n' => get_string('struct_hist_mod', 'local_crea', (object)['n' => (int)$m['n'], 'title' => (string)$m['title'],
                        'hours' => st::hours($m['hours'] !== null ? (int)$m['hours'] : null)]),
                    'id' => self::identity((string)$m['uuid']),
                    'c' => self::summary((array)($m['design'] ?? [])),
                    'dest' => (int)$m['destination'] > 0 ? get_string('ficha_module_n', 'local_crea', (int)$m['destination'])
                        : get_string('struct_dest_retired', 'local_crea'),
                ];
            }
            // The whole fixed copy stays consultable, read-only, with the authority of consult (Codex S16–S18,
            // question 3): its file is served by the same path as any other copy.
            $file = $DB->get_record('local_crea_file', ['objecttype' => 'version', 'objectid' => $version->id,
                'purpose' => 'snapshot']);
            $vers[] = [
                'url' => $file ? \moodle_url::make_pluginfile_url(
                    \context_system::instance()->id,
                    'local_crea',
                    'snapshot',
                    (int)$file->id,
                    '/',
                    $file->filename
                )->out(false) : '',
                'pdf' => $file ? (new \moodle_url('/local/crea/copy.php', ['id' => (int)$file->id]))->out(false) : '',
                'v' => (int)($content['structure'] ?? $version->version),
                'line' => get_string('struct_hist_line', 'local_crea', (object)['req' => (string)($content['request'] ?? ''),
                    'by' => $this->name((int)$version->presentedby), 'at' => validation_view::date((int)$version->timepresented),
                    'hash' => validation_view::short((string)$version->sha256)]),
                'mods' => $mods,
            ];
        }
        return ['vers' => $vers, 'hasvers' => (bool)$vers, 'sver' => st::version((int)$this->project->id),
            'panelurl' => $panelurl->out(false)];
    }

    /**
     * Retired modules kept in the record (P6 «Retirados del diseño activo»).
     *
     * @return string[]
     */
    private function retired(): array {
        global $DB;
        $out = [];
        $acts = $DB->get_records_sql(
            "SELECT a.*, m.title AS mtitle, m.uuid AS muuid
               FROM {local_crea_act} a
               JOIN {local_crea_module} m ON m.id = a.objectid
              WHERE a.projectid = :projectid AND a.objecttype = 'module' AND a.action = 'restructure'
                AND a.result = 'retired' AND m.status = 'retired'
           ORDER BY a.id",
            ['projectid' => (int)$this->project->id]
        );
        foreach ($acts as $act) {
            $payload = (array)json_decode((string)$act->payload, true);
            $out[] = get_string('struct_retired_line', 'local_crea', (object)['n' => (int)($payload['from'] ?? 0),
                'title' => (string)$act->mtitle, 'id' => self::identity((string)$act->muuid),
                'by' => $this->name((int)$act->userid), 'at' => validation_view::date((int)$act->timecreated),
                'req' => (string)$act->reason]);
        }
        return $out;
    }

    /**
     * Who acts now and why the person sees no button (P6 structWhy).
     *
     * @param array $acts
     * @return string
     */
    private function why(array $acts): string {
        $p = $this->project;
        $request = $acts['request'];
        $di = $this->row['di'] ?: get_string('tobeassigned', 'local_crea');
        $sup = $this->row['supervisor'] ?: get_string('tobedesignated', 'local_crea');
        if ($p->mgmtstate !== 'active' || $p->status !== 'development') {
            return get_string('struct_why_stage', 'local_crea');
        }
        if ($acts['propose'] || $acts['decide'] || $acts['apply'] || $acts['check']) {
            return '';
        }
        if (access_service::can('apply_structure', (int)$p->id, 0, $this->userid)) {
            return $request && $request->status === 'pending'
                ? get_string('struct_why_waiting', 'local_crea', (object)['id' => st::code($request), 'sup' => $sup]) : '';
        }
        if (access_service::can('authorize_structure', (int)$p->id, 0, $this->userid)) {
            return get_string('struct_why_sup', 'local_crea');
        }
        return get_string('struct_why_consult', 'local_crea', (object)['di' => $di, 'sup' => $sup]);
    }

    /**
     * What changed after a proposal (P6 «El diseño cambió después de…»).
     *
     * @param array $payload
     * @return string
     */
    private function changed(array $payload): string {
        global $DB;
        if (isset($payload['lapsedtotal'])) {
            return get_string('struct_changed_total', 'local_crea', st::hours((int)$payload['lapsedtotal']));
        }
        $labels = [];
        foreach ((array)($payload['changed'] ?? []) as $uuid) {
            $title = $DB->get_field('local_crea_module', 'title', ['projectid' => (int)$this->project->id, 'uuid' => $uuid]);
            if ($title !== false) {
                $labels[] = (string)$title;
            }
        }
        return $labels ? get_string('struct_changed_mods', 'local_crea', implode(', ', $labels))
            : get_string('struct_changed', 'local_crea');
    }

    /**
     * Activities of a module copy as one line (P6 «Contenido conservado»).
     *
     * @param array $design Content of the module ({@see \local_crea\local\validation\validation_service::module_content()}).
     * @return string
     */
    private static function summary(array $design): string {
        $by = [];
        foreach ((array)($design['activities'] ?? []) as $a) {
            $by[(string)$a['moment']][] = (string)$a['title'];
        }
        $parts = [];
        foreach ($by as $titles) {
            $parts[] = implode('; ', $titles);
        }
        return $parts ? implode(' · ', $parts) : get_string('struct_nocontent', 'local_crea');
    }

    /**
     * The curricular total to show, or why it cannot be read: a damaged source is never replaced (Codex S16–S18 H6).
     *
     * @param int $projectid
     * @return string
     */
    private function total(int $projectid): string {
        try {
            return st::hours(st::total($projectid));
        } catch (\local_crea\local\access\rule_exception $e) {
            return get_string('rule_' . $e->rule, 'local_crea');
        }
    }

    /**
     * Short identity of a module as the panel shows it (the first block of its UUID).
     *
     * @param string $uuid
     * @return string
     */
    public static function identity(string $uuid): string {
        return 'MOD-' . \core_text::strtoupper(substr($uuid, 0, 8));
    }

    /**
     * Full name of a user, read once.
     *
     * @param int $userid
     * @return string
     */
    private function name(int $userid): string {
        if (!isset($this->names[$userid])) {
            $user = $userid ? \core_user::get_user($userid) : null;
            $this->names[$userid] = $user ? fullname($user) : '';
        }
        return $this->names[$userid];
    }
}
