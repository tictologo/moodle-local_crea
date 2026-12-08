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
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\template\template_service;

/**
 * View «Versiones de plantillas institucionales» (P3, UI-C02-002): versions of each family, their
 * availability, the projects that keep them and the acts of the family. Reading only.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class templates_view implements \renderable, \templatable {
    /** @var \stdClass Scope whose leader reads the view. */
    private \stdClass $scope;
    /** @var \stdClass[] Scopes the person leads, keyed by id. */
    private array $scopes;
    /** @var int Viewer. */
    private int $userid;
    /** @var array<int, \stdClass[]> Projects that keep each version, read once per answer. */
    private array $uses = [];

    /**
     * Constructor.
     *
     * @param \stdClass $scope Scope whose leader acts.
     * @param \stdClass[] $scopes Scopes the person leads.
     * @param int $userid Viewer.
     */
    public function __construct(\stdClass $scope, array $scopes, int $userid) {
        $this->scope = $scope;
        $this->scopes = $scopes;
        $this->userid = $userid;
    }

    /**
     * Export for the template local_crea/templates_view.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $scopeid = (int)$this->scope->id;
        $canpublish = access_service::can('template_publish', 0, $scopeid, $this->userid);
        $canwithdraw = access_service::can('template_withdraw', 0, $scopeid, $this->userid);
        // Every project that keeps a version, in one query instead of one or two per version (S8 m6, S9-16).
        $this->uses = [];
        foreach (template_service::uses() as $project) {
            $this->uses[(int)$project->templateid][] = $project;
        }
        $families = [];
        foreach (template_service::families() as $family) {
            $versions = [];
            foreach ($family['versions'] as $row) {
                $versions[] = $this->version($row, $canpublish, $canwithdraw);
            }
            $families[] = [
                'idnumber' => $family['idnumber'],
                'name' => $family['name'],
                'versions' => $versions,
                'acts' => $this->acts($family['idnumber']),
            ];
        }
        $scopes = [];
        foreach ($this->scopes as $scope) {
            $scopes[] = [
                'id' => (int)$scope->id,
                'name' => format_string($scope->name, true, ['escape' => false]),
                'selected' => (int)$scope->id === $scopeid,
            ];
        }
        return [
            'scopeid' => $scopeid,
            'scopename' => format_string($this->scope->name, true, ['escape' => false]),
            'scopes' => $scopes,
            'severalscopes' => count($scopes) > 1,
            'action' => (new \moodle_url('/local/crea/templates.php'))->out(false),
            'hasfamilies' => (bool)$families,
            'families' => $families,
        ];
    }

    /**
     * One row of the table of versions.
     *
     * @param \stdClass $row
     * @param bool $canpublish
     * @param bool $canwithdraw
     * @return array
     */
    private function version(\stdClass $row, bool $canpublish, bool $canwithdraw): array {
        $manifest = template_service::manifest($row);
        $lines = [];
        if ($row->status === 'prepared') {
            $lines[] = get_string('tpl_notpublished', 'local_crea');
            $lines[] = get_string('tpl_preparedon', 'local_crea', $this->date((int)$row->timeprepared));
        } else {
            $lines[] = get_string('tpl_publishedline', 'local_crea', (object)[
                'who' => $this->name((int)$row->publishedby),
                'date' => $this->date((int)$row->timepublished),
            ]);
            $lines[] = (string)$row->publishref;
            if ($row->status === 'withdrawn') {
                $lines[] = get_string('tpl_withdrawnline', 'local_crea', (object)[
                    'who' => $this->name((int)$row->withdrawnby),
                    'date' => $this->date((int)$row->timewithdrawn),
                ]);
                $lines[] = get_string('tpl_reasonline', 'local_crea', (string)$row->withdrawreason);
            }
        }
        $use = $this->use((int)$row->id);
        $kinds = array_map(fn($k) => get_string('tpl_kind_' . $k, 'local_crea'), (array)($manifest['kinds'] ?? []));
        return [
            'id' => (int)$row->id,
            'version' => (int)$row->version,
            'package' => (string)$row->packageref,
            'hash' => substr((string)$row->sha256, 0, 4) . '…' . substr((string)$row->sha256, -4),
            'sha256' => (string)$row->sha256,
            'intact' => template_service::intact($row),
            'statuscls' => ['prepared' => 'local-crea-pill-amber', 'published' => 'local-crea-pill-green'][$row->status] ?? '',
            'statustext' => get_string('tpl_status_' . $row->status, 'local_crea'),
            'publines' => array_values(array_filter($lines, fn($l) => $l !== '')),
            'used' => $use['count'] > 0 ? $use : false,
            'canpublish' => $canpublish && $row->status === 'prepared',
            'canwithdraw' => $canwithdraw && $row->status === 'published',
            'kinds' => implode(', ', $kinds),
            'prepared' => $this->date((int)$row->timeprepared),
            'components' => array_values(array_map(fn($c) => (string)$c['name'], (array)($manifest['components'] ?? []))),
            'changes' => array_values(array_map('strval', (array)($manifest['changes'] ?? []))),
            'haschanges' => !empty($manifest['changes']),
        ];
    }

    /**
     * Projects that keep a version: codes only of the scopes the person leads.
     *
     * @param int $templateid
     * @return array count, label, list and others.
     */
    private function use(int $templateid): array {
        $projects = $this->uses[$templateid] ?? [];
        $codes = [];
        $others = 0;
        foreach ($projects as $p) {
            if (isset($this->scopes[(int)$p->scopeid])) {
                $codes[] = (string)$p->code;
            } else {
                $others++;
            }
        }
        $count = count($projects);
        return [
            'count' => $count,
            'label' => get_string($count === 1 ? 'tpl_project' : 'tpl_projects', 'local_crea'),
            'list' => implode(', ', $codes),
            'others' => $others ? get_string('tpl_otherscopes', 'local_crea', $others) : '',
        ];
    }

    /**
     * History of the family, newest first (P3 «Actos de la familia»).
     *
     * @param string $family
     * @return array[]
     */
    private function acts(string $family): array {
        $items = [];
        foreach (template_service::acts($family) as $act) {
            $payload = (array)json_decode((string)$act->payload, true);
            $a = (object)[
                'version' => (int)$act->objectversion,
                'package' => (string)($payload['after']['package'] ?? ''),
                'reason' => (string)$act->reason,
            ];
            $text = get_string('tpl_act_' . $act->action, 'local_crea', $a);
            $who = $act->func === template_service::DEVELOPMENT
                ? get_string('tpl_development', 'local_crea')
                : $this->name((int)$act->userid) . ' · ' . get_string('func_' . $act->func, 'local_crea');
            $items[] = ['text' => $text, 'who' => $who, 'date' => $this->date((int)$act->timecreated)];
        }
        return array_reverse($items);
    }

    /**
     * Full name of a person.
     *
     * @param int $userid
     * @return string
     */
    private function name(int $userid): string {
        $user = $userid > 0 ? \core_user::get_user($userid) : null;
        return $user ? fullname($user) : '';
    }

    /**
     * Date in America/Bogota.
     *
     * @param int $timestamp
     * @return string
     */
    private function date(int $timestamp): string {
        return $timestamp > 0 ? userdate($timestamp, get_string('strftimedate', 'langconfig'), cal::TIMEZONE) : '';
    }

    /**
     * Script of the view: «Ver paquete» in a modal and the forms to publish and withdraw.
     *
     * @param \moodle_page $page
     */
    public static function require_js(\moodle_page $page): void {
        $page->requires->js_amd_inline("
require(['core/modal', 'core_form/modalform', 'core/toast', 'core/notification', 'core/str'],
function(Modal, ModalForm, Toast, Notification, Str) {
" . page::guard_js() . "    var root = document.querySelector('[data-region=\"local_crea-templates\"]');
    if (!root) {
        return;
    }
    var forms = {
        'local_crea-tplpublish': ['local_crea\\\\form\\\\template_publish_form', 'tpl_publishtitle', 'tpl_publishbutton'],
        'local_crea-tplwithdraw': ['local_crea\\\\form\\\\template_withdraw_form', 'tpl_withdrawtitle', 'tpl_withdrawbutton']
    };
    root.addEventListener('click', function(e) {
        var button = e.target.closest('[data-action]');
        if (!button) {
            return;
        }
        if (forms[button.dataset.action]) {
            e.preventDefault();
            var spec = forms[button.dataset.action];
            var form = new ModalForm({
                formClass: spec[0],
                args: {scopeid: button.dataset.scopeid, templateid: button.dataset.templateid},
                modalConfig: {title: Str.get_string(spec[1], 'local_crea', button.dataset.version), large: true},
                saveButtonText: Str.get_string(spec[2], 'local_crea'),
                returnFocus: button
            });
            localCreaGuard(form);
            form.addEventListener(form.events.FORM_SUBMITTED, function(ev) {
                Toast.add(ev.detail.message);
                window.location.reload();
            });
            form.show();
            return;
        }
        if (button.dataset.action === 'local_crea-tplpackage') {
            e.preventDefault();
            var source = document.getElementById(button.dataset.target);
            var title = document.createElement('span');
            title.textContent = button.dataset.title || '';
            Modal.create({title: title.outerHTML, body: source ? source.innerHTML : '', large: true, show: true,
                removeOnClose: true, returnElement: button}).catch(Notification.exception);
        }
    });
    root.addEventListener('change', function(e) {
        if (e.target.matches('[data-crea-autosubmit]')) {
            e.target.form.submit();
        }
    });
});");
    }
}
