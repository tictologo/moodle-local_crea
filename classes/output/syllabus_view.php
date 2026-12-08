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
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\syllabus\package_copy;
use local_crea\local\template\template_service;

/**
 * Syllabus tab of a project (P3, UI-C02-001, RF-C02-001, RF-C02-002).
 *
 * Shows where the curricular source comes from, its version, who adopted it and the template fixed
 * with it, and the source read as a document. Only the assigned DI sees the actions; everybody else
 * with consult authority reads it (RN-002, RN-029: no curricular approval is asked again).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class syllabus_view {
    /** @var \stdClass Project. */
    private \stdClass $project;

    /** @var \stdClass|null Current source (draft or adopted). */
    private ?\stdClass $row;

    /** @var \stdClass|null Adopted version, the one that rules. */
    private ?\stdClass $adopted;

    /** @var \stdClass|null Version in preparation (first record or a new document, RF-C02-003). */
    private ?\stdClass $draft;

    /** @var package_copy|null Latest package from Syllabus. */
    private ?package_copy $package = null;

    /** @var bool Whether the current user may adopt (assigned DI, active project, stage). */
    private bool $editable;

    /**
     * Constructor.
     *
     * @param \stdClass $project
     * @param int $userid Reader.
     */
    public function __construct(\stdClass $project, int $userid) {
        $this->project = $project;
        $this->row = cur::current((int)$project->id);
        $this->adopted = cur::adopted((int)$project->id);
        $this->draft = cur::draft((int)$project->id);
        $this->editable = access_service::can('adopt_source', (int)$project->id, 0, $userid);
        if ($project->origin === 'syllabus' && $this->editable) {
            // Only the DI who can adopt reads Syllabus from here (S10-8). Also after adopting: a later
            // version fixed in Syllabus is offered, never applied (RF-C02-003).
            $this->package = cur::latest_package($project, $userid);
        }
    }

    /**
     * Whether the page shows the manual form: manual origin, a version in preparation (or nothing adopted)
     * and the assigned DI.
     *
     * @return bool
     */
    public function manual_form(): bool {
        return $this->editable && $this->project->origin === 'manual' && (!$this->adopted || $this->draft);
    }

    /**
     * Context of local_crea/syllabus_tab.
     *
     * @param bool $autoadopt Open the adoption at once (the manual record was complete).
     * @return array
     */
    public function export(bool $autoadopt = false): array {
        $project = $this->project;
        $adopted = $this->adopted;
        $di = $this->person_of('di');
        $notices = [];
        if ($project->mgmtstate === 'suspended') {
            $notices[] = $this->notice('warning', 'cur_suspended', 'cur_suspended_text');
        } else if ($project->mgmtstate === 'cancelled') {
            $notices[] = $this->notice('warning', 'cur_cancelled', 'cur_cancelled_text');
        } else if ($project->status === 'received') {
            $notices[] = $this->notice('info', 'cur_closed', 'cur_closed_text');
        }
        $consult = '';
        if (!$this->editable && $project->mgmtstate === 'active' && !in_array($project->status, ['received'], true)) {
            $consult = get_string('cur_consult', 'local_crea', $di ?: get_string('tobeassigned', 'local_crea'));
        }
        $who = get_string('cur_decide_di', 'local_crea', $di ?: get_string('tobeassigned', 'local_crea'));

        $document = null;
        if ($adopted && !cur::intact($adopted)) {
            // The fixed copy no longer matches its fingerprint: keep the record, show the diagnosis and use
            // nothing of it (S9-10).
            $notices[] = $this->notice('danger', 'cur_damaged', 'cur_damaged_text', (object)[
                'version' => (int)$adopted->version, 'sha256' => (string)$adopted->sha256]);
        } else if ($project->origin === 'syllabus') {
            $pending = cur::mismatch_pending((int)$project->id);
            if (!$adopted && $this->package) {
                $buttons = [];
                if ($this->editable) {
                    $buttons[] = ['button' => get_string('cur_review_adopt', 'local_crea'), 'action' => 'local_crea-adopt',
                        'cls' => 'btn-primary'];
                    if (!$pending) {
                        $buttons[] = ['button' => get_string('cur_nomatch', 'local_crea'), 'action' => 'local_crea-nomatch',
                            'cls' => 'btn-secondary'];
                    }
                }
                $notices[] = $this->notice(
                    'warning',
                    'cur_notstarted',
                    'cur_pkg_review',
                    $this->package_label($this->package),
                    $who,
                    $buttons
                );
                $document = $this->document(null, $this->package, 'pend');
            } else if (!$adopted) {
                $notices[] = $this->notice('warning', 'cur_notstarted', 'cur_pkg_unavailable', null, $who);
            } else {
                if (
                    $this->package && $this->package->version > (int)$adopted->packageversion
                        && $project->mgmtstate === 'active' && in_array($project->status, ['programmed', 'development'], true)
                ) {
                    $notices[] = $this->notice(
                        'info',
                        'cur_newver',
                        'cur_newver_text',
                        (object)['version' => $this->package->version, 'date' => $this->date($this->package->timecreated),
                        'adopted' => (int)$adopted->packageversion],
                        $who,
                        $this->editable ? [['button' => get_string('cur_newver_button', 'local_crea'),
                        'action' => 'local_crea-adopt', 'cls' => 'btn-primary']] : []
                    );
                }
                $document = $this->document($adopted, null, 'ok');
            }
            if ($pending && !$adopted) {
                $notices[] = $this->notice('info', 'cur_nomatch_pending', 'cur_nomatch_pending_text');
            }
        } else if (!$adopted) {
            if (!$this->manual_form()) {
                $notices[] = $this->notice(
                    'warning',
                    'cur_preparing',
                    'cur_preparing_text',
                    null,
                    get_string('cur_resolve_di', 'local_crea', $di ?: get_string('tobeassigned', 'local_crea'))
                );
                $document = $this->row ? $this->document($this->row, null, 'prep') : null;
            }
        } else {
            if ($this->draft) {
                $notices[] = $this->notice('info', 'cur_newdoc_open', 'cur_newdoc_open_text', (object)[
                    'version' => (int)$adopted->version, 'docversion' => (string)$this->draft->docversion]);
            }
            $document = $this->document($adopted, null, 'ok');
        }

        return [
            'projectid' => (int)$project->id,
            'packageversion' => $this->package ? $this->package->version : 0,
            'autoadopt' => $autoadopt && $this->manual_form(),
            'notices' => $notices,
            'consult' => $consult,
            'cn' => $this->curricular_notice($adopted),
            'hasdocument' => $document !== null,
            'document' => $document,
        ];
    }

    /**
     * The curricular notice: origin, version, template and history (P3 «Archivo curricular y versión adoptada»).
     *
     * @param \stdClass|null $adopted
     * @return array
     */
    private function curricular_notice(?\stdClass $adopted): array {
        global $DB;

        $project = $this->project;
        $lines = [];
        if ($project->origin === 'syllabus') {
            $title = $adopted ? 'cur_cn_title' : 'cur_cn_pending';
            if ($adopted) {
                $lines[] = get_string('cur_cn_package', 'local_crea', (object)['version' => (int)$adopted->packageversion,
                    'code' => (string)$adopted->docversion, 'date' => $this->date((int)$adopted->docdate)]);
            } else if ($this->package) {
                $lines[] = get_string('cur_cn_package', 'local_crea', (object)['version' => $this->package->version,
                    'code' => $this->package->requestcode, 'date' => $this->date($this->package->timecreated)]);
            }
            $lines[] = get_string('cur_cn_origin_syllabus', 'local_crea', (object)[
                'code' => (string)($project->requestcode ?? ''),
                'date' => $this->date((int)($project->timereceived ?? 0)),
            ]);
        } else {
            $title = $adopted ? 'cur_cn_title' : 'cur_cn_preparing';
            $row = $adopted ?? $this->row;
            $file = $row && (int)$row->fileid > 0 ? $DB->get_record('local_crea_file', ['id' => $row->fileid]) : null;
            $parts = [$file ? $file->filename : get_string('cur_cn_nofile', 'local_crea')];
            $parts[] = $row && trim((string)$row->docversion) !== '' ? $row->docversion
                : get_string('cur_cn_noversion', 'local_crea');
            if ($row && (int)$row->docdate > 0) {
                $parts[] = get_string('cur_cn_approved', 'local_crea', $this->date((int)$row->docdate));
            }
            $lines[] = implode(' · ', $parts);
            $lines[] = get_string('cur_cn_origin_manual', 'local_crea');
        }
        $template = (int)$project->templateid > 0 ? $DB->get_record('local_crea_template', ['id' => $project->templateid]) : null;
        if ($template) {
            $lines[] = get_string(
                $template->status === 'withdrawn' ? 'cur_cn_template_kept' : 'cur_cn_template',
                'local_crea',
                (object)['family' => $template->familyname, 'version' => (int)$template->version,
                'package' => $template->packageref]
            );
            if (!\local_crea\local\template\template_service::intact($template)) {
                $lines[] = get_string('cur_cn_template_damaged', 'local_crea');
            }
        } else {
            $lines[] = get_string('cur_cn_template_none', 'local_crea');
        }
        if ($adopted) {
            $lines[] = get_string('cur_cn_adoptedby', 'local_crea', (object)['name' => $this->name((int)$adopted->adoptedby),
                'date' => $this->date((int)$adopted->timeadopted)]);
        } else if ($this->row && $this->row->origin === 'manual') {
            $lines[] = get_string('cur_cn_lastdraft', 'local_crea', $this->date((int)$this->row->timemodified));
        }
        if ($adopted && (int)$adopted->version > 1) {
            $lines[] = get_string('cur_cn_version', 'local_crea', (int)$adopted->version);
        }
        $hint = '';
        $acts = [];
        $active = $project->mgmtstate === 'active' && in_array($project->status, ['programmed', 'development'], true);
        $newer = $active ? cur::newer_templates($project) : [];
        if ($newer) {
            $hint = get_string(count($newer) > 1 ? 'cur_tpl_newer_many' : 'cur_tpl_newer_one', 'local_crea', implode(
                ', ',
                array_map(fn($t) => 'v' . (int)$t->version, $newer)
            ));
            if ($adopted && access_service::can('adopt_template', (int)$project->id)) {
                $acts[] = ['label' => get_string('cur_tpl_adopt', 'local_crea'), 'action' => 'local_crea-template'];
            }
        }
        if ($adopted && $this->editable && $project->origin === 'manual' && !$this->draft) {
            $acts[] = ['label' => get_string('cur_update', 'local_crea'), 'action' => 'local_crea-update'];
        }
        $history = [];
        foreach (array_reverse(cur::acts((int)$project->id)) as $act) {
            $key = $act->action === 'request' ? 'cur_act_nomatch' : 'cur_act_' . $act->action;
            $payload = json_decode((string)$act->payload, true);
            $sha256 = is_array($payload) && is_string($payload['sha256'] ?? null) ? $payload['sha256'] : '';
            $history[] = ['text' => get_string($key, 'local_crea') . ($act->reason !== null && $act->reason !== ''
                ? ' ' . get_string('cur_act_reason', 'local_crea', $act->reason) : ''),
                'who' => $this->name((int)$act->userid), 'date' => $this->date((int)$act->timecreated),
                // The fingerprint of each fixed version, to check integrity from the tab (RN-010).
                'hash' => $sha256 !== '' ? substr($sha256, 0, 12) : '', 'hashfull' => $sha256];
        }
        return ['title' => get_string($title, 'local_crea'), 'lines' => $lines, 'history' => $history,
            'hashistory' => (bool)$history, 'hint' => $hint, 'acts' => $acts, 'hasacts' => (bool)$acts];
    }

    /**
     * The source as a document.
     *
     * @param \stdClass|null $row
     * @param package_copy|null $copy
     * @param string $state ok (adopted), pend (package to adopt) or prep (manual draft).
     * @return array
     */
    private function document(?\stdClass $row, ?package_copy $copy, string $state): array {
        $model = cur::model($row, $copy);
        $syllabus = $model['origin'] === 'syllabus';
        $fields = $syllabus ? [] : cur::fields($row);
        $tag = function (string $key) use ($syllabus, $fields): array {
            if ($syllabus) {
                return ['cls' => 'sy', 'text' => get_string('cur_tag_package', 'local_crea')];
            }
            if ($fields[$key]['absent']) {
                return ['cls' => 'ab', 'text' => get_string('cur_tag_absent', 'local_crea')];
            }
            return trim($fields[$key]['value']) === '' ? ['cls' => 'bad', 'text' => get_string('cur_tag_none', 'local_crea')]
                : ['cls' => 'tr', 'text' => get_string('cur_tag_transcribed', 'local_crea')];
        };
        $absent = fn(string $key) => !$syllabus && $fields[$key]['absent'] ? get_string('cur_absent', 'local_crea') : '';
        $text = function (string $value, string $key) use ($absent): array {
            return ['paras' => $value !== '' ? [$value] : [], 'absent' => $value === '' ? ($absent($key)
                ?: get_string('cur_notrecorded', 'local_crea')) : ''];
        };
        $tile = function (string $label, string $value, string $key) use ($absent): array {
            $abs = $value === '';
            return ['k' => get_string($label, 'local_crea'), 'v' => $abs ? ($absent($key) ?: '—') : $value, 'abs' => $abs];
        };
        // The ten sections of P3, in its order (Antigravity S10, hallazgo 5.1).
        $sections = [];
        $sections[] = ['id' => 'ident', 'title' => get_string('cur_sec_ident', 'local_crea'), 'tag' => $tag('code'),
            'hastiles' => true, 'tiles' => [
                $tile('cur_field_code', $model['code'], 'code'),
                $tile('cur_field_hours', $model['hours'], 'hours'),
                $tile('cur_field_credits', $model['credits'], 'credits'),
            ], 'paras' => $model['program'] !== '' ? [$model['program'] . ($model['unit'] !== '' ? ' · ' . $model['unit'] : '')]
            : []];
        $sections[] = ['id' => 'just', 'title' => get_string('cur_sec_justification', 'local_crea'),
            'tag' => $tag('justification')] + $text($model['justification'], 'justification');
        if (!$syllabus) {
            $sections[] = ['id' => 'gen', 'title' => get_string('cur_sec_general', 'local_crea'),
                'tag' => $tag('general')] + $text($model['general'], 'general');
        }
        $objs = [];
        $themes = [];
        foreach ($model['modules'] as $i => $module) {
            $kick = get_string('cur_module', 'local_crea', $i + 1);
            $title = trim((string)($module['title'] ?? ''));
            // A title «Módulo 1» typed for module 1 is not repeated (Antigravity S10, 5.2).
            $sub = preg_match('/^(m[óo]dulo|module)\s*' . ($i + 1) . '$/iu', $title) ? '' : $title;
            $notes = !empty($module['themes']) ? implode(' · ', $module['themes']) : get_string('cur_notrecorded', 'local_crea');
            $objs[] = ['kick' => $kick, 'sub' => $sub, 'text' => $module['statement'],
                'meta' => !empty($module['cognitive']) ? get_string('cur_cognitive', 'local_crea', $module['cognitive']) : ''];
            $themes[] = ['kick' => $kick, 'sub' => $sub,
                'text' => $notes,
                'meta' => $module['hours'] !== null ? get_string('cur_modhours', 'local_crea', (int)$module['hours'])
                    : get_string('cur_modhours_design', 'local_crea')];
        }
        $sections[] = ['id' => 'esen', 'title' => get_string('cur_sec_essentials', 'local_crea'), 'tag' => $tag('essentials'),
            'objs' => $objs, 'absent' => $objs ? '' : get_string('cur_notrecorded', 'local_crea')];
        $list = function (string $id, string $title, array $items, string $key) use ($tag, $absent): array {
            return ['id' => $id, 'title' => get_string($title, 'local_crea'), 'tag' => $tag($key), 'items' => $items,
                'hasitems' => (bool)$items,
                'absent' => $items ? '' : ($absent($key) ?: get_string('cur_notrecorded', 'local_crea'))];
        };
        $sections[] = $list('trans', 'cur_sec_transversals', $model['transversals'], 'transversals');
        $sections[] = ['id' => 'mods', 'title' => get_string('cur_sec_themes', 'local_crea'), 'tag' => $tag('modules'),
            'objs' => $themes, 'absent' => $themes ? '' : get_string('cur_notrecorded', 'local_crea')];
        $sections[] = $list('bib', 'cur_sec_bibliography', $model['bibliography'], 'bibliography');
        // Neither the package nor the manual record carries competences: shown absent, never invented (P3).
        $sections[] = ['id' => 'comp', 'title' => get_string('cur_sec_competences', 'local_crea'),
            'tag' => ['cls' => 'ab', 'text' => get_string('cur_tag_absent', 'local_crea')],
            'absent' => get_string($syllabus ? 'cur_comp_absent_package' : 'cur_comp_absent_document', 'local_crea')];
        $sections[] = ['id' => 'met', 'title' => get_string('cur_sec_methodology', 'local_crea'),
            'tag' => $tag('methodology')] + $text($model['methodology'], 'methodology');
        $sections[] = ['id' => 'eva', 'title' => get_string('cur_sec_evaluation', 'local_crea'),
            'tag' => $tag('evaluation')] + $text($model['evaluation'], 'evaluation');

        $badges = ['ok' => ['ok', 'cur_badge_adopted'], 'pend' => ['ab', 'cur_badge_pending'], 'prep' => ['ab', 'cur_badge_draft']];
        [$cls, $badge] = $badges[$state];
        return [
            'eyebrow' => get_string($syllabus ? 'cur_tag_package' : 'cur_eyebrow_manual', 'local_crea'),
            'title' => trim($model['code'] . ($model['program'] !== '' ? ' · ' . $model['program'] : '')) ?:
                get_string('cur_untitled', 'local_crea'),
            'line' => $syllabus ? get_string('cur_line_package', 'local_crea') : get_string('cur_line_manual', 'local_crea'),
            'badge' => ['cls' => $cls, 'text' => get_string($badge, 'local_crea')],
            'sections' => $sections,
            'footnote' => $syllabus && $state === 'ok' && $this->editable ? get_string('cur_pkg_footnote', 'local_crea') : '',
        ];
    }

    /**
     * A notice of the tab.
     *
     * @param string $tone
     * @param string $title
     * @param string $text
     * @param mixed $a
     * @param string $who
     * @param array[] $buttons Each with button (label), action and cls.
     * @return array
     */
    private function notice(string $tone, string $title, string $text, $a = null, string $who = '', array $buttons = []): array {
        return ['tone' => $tone, 'danger' => $tone === 'danger', 'title' => get_string($title, 'local_crea'),
            'text' => get_string($text, 'local_crea', $a), 'who' => $who, 'hasbutton' => (bool)$buttons,
            'buttons' => $buttons];
    }

    /**
     * Label of a package version.
     *
     * @param package_copy $copy
     * @return \stdClass
     */
    private function package_label(package_copy $copy): \stdClass {
        return (object)['code' => $copy->requestcode, 'version' => $copy->version, 'date' => $this->date($copy->timecreated)];
    }

    /**
     * Current person of a function in the project.
     *
     * @param string $func
     * @return string
     */
    private function person_of(string $func): string {
        global $DB;

        $rows = $DB->get_records_select(
            'local_crea_assignment',
            'projectid = :projectid AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['projectid' => $this->project->id, 'func' => $func, 'now1' => time(), 'now2' => time()],
            'id ASC',
            'id, userid',
            0,
            1
        );
        return $rows ? $this->name((int)reset($rows)->userid) : '';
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
     * Template versions offered for adoption.
     *
     * @return \stdClass[]
     */
    public static function adoptable_templates(): array {
        return template_service::adoptable();
    }

    /**
     * Script of the tab: «Revisar y adoptar» opens the adoption form in a modal.
     *
     * @param \moodle_page $page
     */
    public static function require_js(\moodle_page $page): void {
        $page->requires->js_amd_inline("
require(['core_form/modalform', 'core/toast', 'core/str'], function(ModalForm, Toast, Str) {
" . page::guard_js() . "    var root = document.querySelector('[data-region=\"local_crea-syllabus\"]');
    if (!root) {
        return;
    }
    var forms = {
        'local_crea-adopt': ['curricular_adopt_form', 'cur_adopt_title', 'cur_adopt_button'],
        'local_crea-nomatch': ['curricular_nomatch_form', 'cur_nomatch_title', 'cur_nomatch_button'],
        'local_crea-update': ['curricular_update_form', 'cur_update', 'cur_upd_continue'],
        'local_crea-fix': ['curricular_fix_form', 'cur_fix_title', 'cur_fix_button'],
        'local_crea-newdoc': ['curricular_newdoc_form', 'cur_newdoc_title', 'cur_newdoc_button'],
        'local_crea-template': ['curricular_template_form', 'cur_tpl_title', 'cur_tpl_button']
    };
    var open = function(action, button, extra) {
        var spec = forms[action];
        var args = {projectid: root.dataset.projectid, packageversion: root.dataset.packageversion};
        Object.keys(extra || {}).forEach(function(key) {
            args[key] = extra[key];
        });
        var form = new ModalForm({
            formClass: 'local_crea\\\\form\\\\' + spec[0],
            args: args,
            modalConfig: {title: Str.get_string(spec[1], 'local_crea'), large: true},
            saveButtonText: Str.get_string(spec[2], 'local_crea'),
            returnFocus: button
        });
        localCreaGuard(form);
        form.addEventListener(form.events.FORM_SUBMITTED, function(ev) {
            if (ev.detail.next) {
                open(ev.detail.next === 'newdoc' ? 'local_crea-newdoc' : 'local_crea-fix', button, {field: ev.detail.field});
                return;
            }
            Toast.add(ev.detail.message);
            window.location.href = ev.detail.url;
        });
        form.show();
    };
    root.addEventListener('click', function(e) {
        var button = e.target.closest('[data-action]');
        if (button && forms[button.dataset.action]) {
            e.preventDefault();
            open(button.dataset.action, button);
        }
    });
    if (root.dataset.autoadopt) {
        open('local_crea-adopt', null);
    }
});");
    }
}
