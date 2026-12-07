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

    /** @var package_copy|null Latest package from Syllabus while nothing is adopted. */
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
        $this->editable = access_service::can('adopt_source', (int)$project->id, 0, $userid);
        if ($project->origin === 'syllabus' && (!$this->row || $this->row->status !== 'adopted')) {
            $this->package = cur::latest_package($project, $userid);
        }
    }

    /**
     * Whether the page shows the manual form: manual origin, nothing adopted and the assigned DI.
     *
     * @return bool
     */
    public function manual_form(): bool {
        return $this->editable && $this->project->origin === 'manual' && !cur::adopted((int)$this->project->id);
    }

    /**
     * Context of local_crea/syllabus_tab.
     *
     * @param bool $autoadopt Open the adoption at once (the manual record was complete).
     * @return array
     */
    public function export(bool $autoadopt = false): array {
        $project = $this->project;
        $adopted = $this->row && $this->row->status === 'adopted' ? $this->row : null;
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
            if (!$adopted && $this->package) {
                $notices[] = $this->notice(
                    'warning',
                    'cur_notstarted',
                    'cur_pkg_review',
                    $this->package_label($this->package),
                    $who,
                    $this->editable ? ['button' => get_string('cur_review_adopt', 'local_crea'),
                    'action' => 'local_crea-adopt'] : []
                );
                $document = $this->document(null, $this->package, 'pend');
            } else if (!$adopted) {
                $notices[] = $this->notice('warning', 'cur_notstarted', 'cur_pkg_unavailable', null, $who);
            } else {
                $document = $this->document($adopted, null, 'ok');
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
            $row = $this->row;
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
        $history = [];
        foreach (array_reverse(cur::acts((int)$project->id)) as $act) {
            $history[] = ['text' => get_string('cur_act_' . $act->action, 'local_crea'),
                'who' => $this->name((int)$act->userid), 'date' => $this->date((int)$act->timecreated)];
        }
        return ['title' => get_string($title, 'local_crea'), 'lines' => $lines, 'history' => $history,
            'hashistory' => (bool)$history];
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
        $sections = [];
        $sections[] = ['id' => 'ident', 'title' => get_string('cur_sec_ident', 'local_crea'), 'tag' => $tag('code'),
            'hastiles' => true, 'tiles' => [
                $tile('cur_field_code', $model['code'], 'code'),
                $tile('cur_field_hours', $model['hours'], 'hours'),
                $tile('cur_field_credits', $model['credits'], 'credits'),
            ], 'paras' => $model['program'] !== '' ? [$model['program'] . ($model['unit'] !== '' ? ' · ' . $model['unit'] : '')]
            : []];
        $sections[] = ['id' => 'just', 'title' => get_string('cur_field_justification', 'local_crea'),
            'tag' => $tag('justification')] + $text($model['justification'], 'justification');
        if (!$syllabus) {
            $sections[] = ['id' => 'gen', 'title' => get_string('cur_field_general', 'local_crea'),
                'tag' => $tag('general')] + $text($model['general'], 'general');
        }
        $objs = [];
        foreach ($model['modules'] as $i => $module) {
            $meta = [];
            if (!empty($module['cognitive'])) {
                $meta[] = get_string('cur_cognitive', 'local_crea', $module['cognitive']);
            }
            $meta[] = $module['hours'] !== null ? get_string('cur_modhours', 'local_crea', (int)$module['hours'])
                : get_string('cur_modhours_design', 'local_crea');
            if (!empty($module['themes'])) {
                $meta[] = get_string('cur_themes', 'local_crea', implode(' · ', $module['themes']));
            }
            $objs[] = ['kick' => get_string('cur_module', 'local_crea', $i + 1), 'sub' => (string)($module['title'] ?? ''),
                'text' => $module['statement'], 'meta' => implode(' · ', $meta)];
        }
        $sections[] = ['id' => 'mods', 'title' => get_string('cur_sec_modules', 'local_crea'), 'tag' => $tag('essentials'),
            'objs' => $objs, 'absent' => $objs ? '' : get_string('cur_notrecorded', 'local_crea')];
        $list = function (string $id, string $title, array $items, string $key) use ($tag, $absent): array {
            return ['id' => $id, 'title' => get_string($title, 'local_crea'), 'tag' => $tag($key), 'items' => $items,
                'hasitems' => (bool)$items,
                'absent' => $items ? '' : ($absent($key) ?: get_string('cur_notrecorded', 'local_crea'))];
        };
        $sections[] = $list('trans', 'cur_field_transversals', $model['transversals'], 'transversals');
        $sections[] = ['id' => 'met', 'title' => get_string('cur_field_methodology', 'local_crea'),
            'tag' => $tag('methodology')] + $text($model['methodology'], 'methodology');
        $sections[] = ['id' => 'eva', 'title' => get_string('cur_field_evaluation', 'local_crea'),
            'tag' => $tag('evaluation')] + $text($model['evaluation'], 'evaluation');
        $sections[] = $list('bib', 'cur_field_bibliography', $model['bibliography'], 'bibliography');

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
     * @param array $button button and action.
     * @return array
     */
    private function notice(string $tone, string $title, string $text, $a = null, string $who = '', array $button = []): array {
        return ['tone' => $tone, 'danger' => $tone === 'danger', 'title' => get_string($title, 'local_crea'),
            'text' => get_string($text, 'local_crea', $a), 'who' => $who, 'hasbutton' => (bool)$button,
            'button' => $button['button'] ?? '', 'action' => $button['action'] ?? ''];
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
    var root = document.querySelector('[data-region=\"local_crea-syllabus\"]');
    if (!root) {
        return;
    }
    var open = function(button) {
        var form = new ModalForm({
            formClass: 'local_crea\\\\form\\\\curricular_adopt_form',
            args: {projectid: root.dataset.projectid, packageversion: root.dataset.packageversion},
            modalConfig: {title: Str.get_string('cur_adopt_title', 'local_crea'), large: true},
            saveButtonText: Str.get_string('cur_adopt_button', 'local_crea'),
            returnFocus: button
        });
        form.addEventListener(form.events.FORM_SUBMITTED, function(ev) {
            Toast.add(ev.detail.message);
            window.location.href = ev.detail.url;
        });
        form.show();
    };
    root.addEventListener('click', function(e) {
        var button = e.target.closest('[data-action=\"local_crea-adopt\"]');
        if (button) {
            e.preventDefault();
            open(button);
        }
    });
    if (root.dataset.autoadopt) {
        open(null);
    }
});");
    }
}
