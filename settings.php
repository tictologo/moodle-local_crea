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
 * Settings of local_crea (T1 «Capacidades»: local/crea:configure).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig || has_capability('local/crea:configure', context_system::instance())) {
    $settings = new admin_settingpage('local_crea', get_string('pluginname', 'local_crea'), 'local/crea:configure');
    $settings->add(new admin_setting_heading(
        'local_crea/syllabusheading',
        get_string('settings_syllabus', 'local_crea'),
        get_string('settings_syllabus_desc', 'local_crea')
    ));
    $settings->add(new admin_setting_configtext(
        'local_crea/serviceuser',
        get_string('settings_serviceuser', 'local_crea'),
        get_string('settings_serviceuser_desc', 'local_crea'),
        '',
        PARAM_USERNAME
    ));
    // Values of RN-022 in working days of America/Bogota (RF-C07-003, T1 «configure»).
    $settings->add(new admin_setting_heading(
        'local_crea/remindersheading',
        get_string('settings_reminders', 'local_crea'),
        get_string('settings_reminders_desc', 'local_crea')
    ));
    foreach (['before' => 1, 'plus1' => 1, 'plus3' => 3, 'repeat' => 3, 'nodate' => 3] as $name => $default) {
        $settings->add(new admin_setting_configtext(
            'local_crea/reminder_' . $name,
            get_string('settings_reminder_' . $name, 'local_crea'),
            get_string('settings_reminder_' . $name . '_desc', 'local_crea'),
            $default,
            PARAM_INT
        ));
    }
    $ADMIN->add('localplugins', $settings);
}
