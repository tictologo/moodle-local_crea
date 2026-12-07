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

/**
 * Syllabus tab of a project (P3, UI-C02-001, RF-C02-001, RF-C02-002).
 *
 * Every person with consult authority reads the curricular source; only the assigned DI saves the
 * manual draft and adopts (RN-002). Knowing the link gives nothing: without consult authority the
 * page shows the generic denial (RN-008).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_crea\form\curricular_manual_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;
use local_crea\local\curricular\curricular_service;
use local_crea\local\project\portfolio;
use local_crea\output\page;
use local_crea\output\ficha;
use local_crea\output\syllabus_view;

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$id = required_param('id', PARAM_INT);
$return = optional_param('return', '', PARAM_LOCALURL);
$adopt = optional_param('adopt', 0, PARAM_BOOL);

$params = ['id' => $id] + ($return !== '' ? ['return' => $return] : []);
$url = new moodle_url('/local/crea/syllabus.php', $params);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('cur_pagetitle', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));

$leader = (bool)portfolio::led_scopes();
$backurl = $return !== '' ? new moodle_url($return) : new moodle_url('/local/crea/index.php');
$backlabel = get_string($backurl->get_param('view') === 'mine' || !$leader ? 'nav_mine' : 'nav_centre', 'local_crea');
$output = $PAGE->get_renderer('core');

if (!access_service::can('consult', $id)) {
    echo $OUTPUT->header();
    echo page::nav($leader, '');
    echo $output->render_from_template('local_crea/denied', [
        'message' => get_string('denied_project', 'local_crea'),
        'backurl' => (new moodle_url('/local/crea/index.php'))->out(false),
    ]);
    echo $OUTPUT->footer();
    die();
}

$project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
$view = new syllabus_view($project, (int)$USER->id);
$form = null;
$problem = null;
if ($view->manual_form()) {
    $form = new curricular_manual_form($url);
    if ($form->is_cancelled()) {
        redirect($url);
    }
    if ($data = $form->get_data()) {
        try {
            $row = curricular_service::save_draft($id, (int)$data->revision, curricular_manual_form::to_service($data));
            $missing = curricular_service::missing($row);
            if (!empty($data->adopt) && !$missing) {
                redirect(new moodle_url($url, ['adopt' => 1]));
            }
            if (!empty($data->adopt)) {
                $problem = get_string('cur_cannotadopt', 'local_crea', implode(', ', array_map(
                    fn($key) => get_string('cur_field_' . $key, 'local_crea'),
                    $missing
                )));
                $project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
                $view = new syllabus_view($project, (int)$USER->id);
                $form = new curricular_manual_form($url);
                $form->set_data(curricular_manual_form::data_of($project, curricular_service::current($id)));
                $form->force_revision((int)$project->revision);
            } else {
                redirect($url, get_string('cur_draftsaved', 'local_crea'), null, \core\output\notification::NOTIFY_SUCCESS);
            }
        } catch (rule_exception $e) {
            // The draft stays as the DI sent it, with the current revision, so a retry is not stale again.
            $problem = $e->getMessage();
            $project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
            $view = new syllabus_view($project, (int)$USER->id);
            $form = new curricular_manual_form($url);
            $form->set_data(['revision' => (int)$project->revision] + (array)$data);
            $form->force_revision((int)$project->revision);
        } catch (access_denied $e) {
            redirect($url);
        }
    } else if (!$form->is_submitted()) {
        $form->set_data(curricular_manual_form::data_of($project, curricular_service::current($id)));
    }
}

syllabus_view::require_js($PAGE);
ficha::require_js($PAGE);
echo $OUTPUT->header();
echo page::nav($leader, '');
$body = $problem !== null ? $OUTPUT->notification($problem, \core\output\notification::NOTIFY_ERROR) : '';
$body .= $output->render_from_template('local_crea/syllabus_tab', $view->export((bool)$adopt));
if ($form) {
    $body .= html_writer::div($form->render(), 'local-crea');
}
$ficha = new ficha($project, (int)$USER->id, $backurl, $return);
echo $output->render_from_template('local_crea/ficha', $ficha->export('syl', null, $body, $backurl, $backlabel));
echo $OUTPUT->footer();
