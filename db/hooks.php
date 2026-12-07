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
 * Hook callbacks of local_crea.
 *
 * The callbacks of Syllabus run after the simulated provider of Syllabus (priority 100): a real
 * answer of CREA replaces a simulated one for the same item (S4-6).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\di_configuration::class,
        'callback' => [\local_crea\local\syllabus\hook_callbacks::class, 'di_configuration'],
    ],
    [
        'hook' => \local_syllabus\hook\project_status_requested::class,
        'callback' => [\local_crea\local\syllabus\hook_callbacks::class, 'project_status'],
        'priority' => 0,
    ],
    [
        'hook' => \local_syllabus\hook\project_access_requested::class,
        'callback' => [\local_crea\local\syllabus\hook_callbacks::class, 'project_access'],
        'priority' => 0,
    ],
];
