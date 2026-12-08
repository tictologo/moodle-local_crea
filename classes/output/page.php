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

/**
 * Shared parts of the CREA pages: navigation by function and the page script.
 *
 * The script uses only Moodle modules (core_form/modalform, core/modal): the wizard «Registrar
 * iniciativa», the read-only modals (origin of the indicators, blocks, Gestión del proyecto) and the
 * filters that apply on change. Without JavaScript the filters still work with their button.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page {
    /**
     * Navigation of CREA by function (P1): Inicio for everyone enabled, Centro de dirección and Plantillas
     * for leaders (P3).
     *
     * @param bool $leader
     * @param string $current mine, centre, pending, templates or calendar.
     * @return string HTML.
     */
    public static function nav(bool $leader, string $current): string {
        global $USER;

        $items = ['mine' => new \moodle_url('/local/crea/index.php', ['view' => 'mine'])];
        if ($leader) {
            $items['centre'] = new \moodle_url('/local/crea/index.php');
        }
        // Pendientes for everyone, with the unread count (P2, UI-C07-001); Calendario for leaders (UI-C07-002).
        $items['pending'] = new \moodle_url('/local/crea/pending.php');
        if ($leader) {
            $items['templates'] = new \moodle_url('/local/crea/templates.php');
            $items['calendar'] = new \moodle_url('/local/crea/calendar.php');
        }
        $html = '';
        foreach ($items as $key => $url) {
            $attributes = ['class' => 'local-crea-soft'] + ($key === $current ? ['aria-current' => 'page'] : []);
            $label = get_string('nav_' . $key, 'local_crea');
            if ($key === 'pending') {
                $unread = \local_crea\local\inbox\pending_service::unread((int)$USER->id);
                if ($unread) {
                    $bs5 = ficha::bs5();
                    $label = s($label) . ' ' . \html_writer::span(
                        $unread,
                        'badge ' . ($bs5 ? 'bg-warning text-dark' : 'badge-warning'),
                        ['aria-hidden' => 'true']
                    ) . \html_writer::span(
                        get_string('nav_unread', 'local_crea', $unread),
                        $bs5 ? 'visually-hidden' : 'sr-only'
                    );
                } else {
                    $label = s($label);
                }
                $html .= \html_writer::link($url, $label, $attributes);
                continue;
            }
            $html .= \html_writer::link($url, s($label), $attributes);
        }
        $attributes = ['class' => 'local-crea-pnav', 'aria-label' => get_string('pluginname', 'local_crea')];
        return \html_writer::tag('nav', $html, $attributes);
    }

    /**
     * Script that keeps a modal form from losing typed text silently (RN-030, PA-X-006A): once the person has
     * typed or changed a field, closing the dialogue with Cancel, the close button or Escape asks before
     * discarding; a successful save closes it as usual. A failed save (expired session, lost connection) keeps
     * the dialogue open with the text, as core_form/modalform does.
     *
     * The result defines the function «localCreaGuard(form)», to call right after «new ModalForm(...)». While the
     * dialogue is open the session is kept alive, so a long edit does not expire under the person (HU-X-006); a page
     * left open without a dialogue expires as usual.
     *
     * @return string JavaScript for a js_amd_inline() block.
     */
    public static function guard_js(): string {
        global $CFG;
        $str = json_encode([
            'title' => get_string('guard_title', 'local_crea'),
            'body' => get_string('guard_body', 'local_crea'),
            'discard' => get_string('guard_discard', 'local_crea'),
            // While a dialogue is open the session is touched a few times per timeout, never once it closes (S20-1).
            'touch' => max(60, min(600, (int)floor(((int)$CFG->sessiontimeout) / 3))) * 1000,
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return <<<JS
var localCreaGuard = function(form) {
    var G = {$str};
    form.addEventListener(form.events.LOADED, function() {
        var modal = form.modal;
        var dirty = false;
        var asking = false;
        var question = null;
        var mark = function(e) {
            if (e.target && e.target.closest && e.target.closest('form')) {
                dirty = true;
            }
        };
        modal.getRoot()[0].addEventListener('input', mark);
        modal.getRoot()[0].addEventListener('change', mark);
        form.addEventListener(form.events.FORM_SUBMITTED, function() {
            dirty = false;
        });
        var timer = window.setInterval(function() {
            require(['core/ajax'], function(Ajax) {
                Ajax.call([{methodname: 'core_session_touch', args: {}}])[0].catch(function() {
                    return null;
                });
            });
        }, G.touch);
        modal.getRoot().on('modal:hidden modal:destroyed', function() {
            window.clearInterval(timer);
        });
        // Cancel, the close button and Escape all end in hide() or, for a modal form, destroy() (removeOnClose).
        var guard = function(close) {
            return function() {
                if (!dirty) {
                    return close();
                }
                // A question still being created or on screen is answered first; one dismissed without an
                // answer (close button or Escape) no longer counts, so the next close asks again (S22-6).
                if (asking && (!question || (document.body.contains(question.getRoot()[0]) && question.isVisible()))) {
                    return null;
                }
                asking = true;
                question = null;
                require(['core/notification'], function(Notification) {
                    // Discarding closes; Cancel, the close button or Escape on the question keep the text.
                    Notification.saveCancel(G.title, G.body, G.discard, function() {
                        asking = false;
                        dirty = false;
                        close();
                    }, function() {
                        asking = false;
                    }).then(function(modalquestion) {
                        question = modalquestion;
                        return modalquestion;
                    }).catch(function() {
                        asking = false;
                        return null;
                    });
                });
                return null;
            };
        };
        modal.hide = guard(modal.hide.bind(modal));
        modal.destroy = guard(modal.destroy.bind(modal));
    });
    return form;
};

JS;
    }

    /**
     * Require the page script once.
     *
     * @param \moodle_page $page
     */
    public static function require_js(\moodle_page $page): void {
        $title = json_encode(get_string('wizard_title', 'local_crea'));
        $form = json_encode(\local_crea\form\initiative_form::class);
        $startform = json_encode(\local_crea\form\start_form::class);
        $starttitle = json_encode(get_string('start_title', 'local_crea'));
        $startbutton = json_encode(get_string('start_confirm', 'local_crea'));
        $guard = self::guard_js();
        $page->requires->js_amd_inline(<<<JS
require(['core_form/modalform', 'core/modal', 'core/notification', 'core/toast'], function(ModalForm, Modal, Notification, Toast) {
{$guard}    var root = document.querySelector('[data-region="local_crea-centre"]');
    if (!root) {
        return;
    }
    var openWizard = function(button) {
        var args = {scopeid: button.dataset.scopeid, projectid: button.dataset.projectid || 0};
        var form = new ModalForm({
            formClass: {$form},
            moduleName: 'core/modal',
            modalConfig: {title: {$title}, large: true},
            args: args,
            returnFocus: button
        });
        localCreaGuard(form);
        form.addEventListener('click', function(e) {
            var target = e.target.closest('[data-wizaction]');
            var hidden = form.getFormNode() ? form.getFormNode().querySelector('input[name="wizaction"]') : null;
            if (target && hidden) {
                hidden.value = target.dataset.wizaction;
            }
        }, true);
        form.addEventListener(form.events.FORM_SUBMITTED, function(e) {
            var result = e.detail;
            if (result.result === 'missing') {
                // Programming was rejected: the draft is saved; show step 4 with what is missing.
                e.preventDefault();
                form.config.args = {scopeid: result.scopeid, projectid: result.projectid, step: 4,
                    missing: result.missing.join(',')};
                var body = form.getBody(new URLSearchParams(form.config.args).toString());
                form.modal.setBodyContent(body);
                body.then(function() {
                    form.enableButtons();
                    return null;
                }).catch(Notification.exception);
                return;
            }
            window.location.href = result.url;
        });
        form.show();
    };
    var openStart = function(button) {
        // «Revisar condiciones e iniciar» (P2): the DI reviews the conditions and confirms (RF-C01-003).
        var form = new ModalForm({
            formClass: {$startform},
            modalConfig: {title: {$starttitle}, large: true},
            args: {projectid: button.dataset.projectid},
            saveButtonText: {$startbutton},
            returnFocus: button
        });
        localCreaGuard(form);
        form.addEventListener(form.events.FORM_SUBMITTED, function(e) {
            Toast.add(e.detail.message);
            window.location.href = e.detail.url;
        });
        // As in P2, «Confirmar inicio» stays disabled while a condition fails; the server checks again.
        form.addEventListener(form.events.LOADED, function() {
            var check = function() {
                var body = form.modal.getRoot()[0];
                var save = body.querySelector('[data-action="save"]');
                if (save) {
                    save.disabled = !!body.querySelector('[data-crea-blocked]');
                }
            };
            form.modal.getRoot().on('modal:bodyRendered', check);
        });
        form.show();
    };
    var openStatic = function(button) {
        var source = document.getElementById(button.dataset.creaModal);
        if (!source) {
            return;
        }
        // The title comes from data: it is shown as text, never as HTML.
        var title = document.createElement('span');
        title.textContent = button.dataset.title || '';
        Modal.create({title: title.outerHTML, body: source.innerHTML, large: true, show: true,
            removeOnClose: true, returnElement: button}).catch(Notification.exception);
    };
    root.addEventListener('click', function(e) {
        var wizard = e.target.closest('[data-crea-wizard]');
        if (wizard) {
            e.preventDefault();
            openWizard(wizard);
            return;
        }
        var start = e.target.closest('[data-crea-start]');
        if (start) {
            e.preventDefault();
            openStart(start);
            return;
        }
        var modal = e.target.closest('[data-crea-modal]');
        if (modal) {
            e.preventDefault();
            openStatic(modal);
        }
    });
    root.addEventListener('change', function(e) {
        if (e.target.matches('[data-crea-autosubmit]')) {
            e.target.form.submit();
        }
    });
});
JS
        );
    }
}
