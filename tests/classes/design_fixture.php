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

namespace local_crea\tests;

use local_crea\local\curricular\curricular_service;
use local_crea\local\project\start_service;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixture.php');

/**
 * Psicología del aprendizaje (ficticio) with three modules (HU-C03-001): a programmed VIR-024 whose DI
 * adopts a manual record and, when asked, starts the development. Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class design_fixture extends fixture {
    /** @var string[] Modules of the record. */
    public const MODULES = ['Fundamentos del aprendizaje', 'Aplicación de teorías del aprendizaje',
        'Diseño de una intervención educativa'];

    /**
     * VIR-024 programmed, with every minimum of RF-C01-002 and a published template.
     *
     * @param \testing_data_generator $generator
     */
    public function __construct(\testing_data_generator $generator) {
        parent::__construct($generator, ['status' => 'programmed', 'prevstatus' => 'initiative',
            'unitname' => 'Facultad de Psicología (ficticia)', 'requester' => 'Dirección de programa (ficticia)',
            'purpose' => 'Virtualizar el curso (ficticio).', 'priority' => 'high', 'priorityreason' => 'Ficticia.',
            'kind' => 'virtualization', 'scopenote' => 'Curso completo (ficticio).', 'syllabusstate' => 'available',
            'assessment' => 'Valoración ficticia.', 'nodependencies' => 1]);
        $crea = $generator->get_plugin_generator('local_crea');
        $crea->create_commitment(['projectid' => $this->project->id, 'kind' => 'startplanned',
            'datecurrent' => time() - 5 * DAYSECS]);
        $crea->create_commitment(['projectid' => $this->project->id, 'kind' => 'general',
            'datecurrent' => time() + 60 * DAYSECS]);
        $this->template = $crea->create_template(['version' => 1, 'status' => 'published']);
    }

    /** @var \stdClass Published template. */
    public \stdClass $template;

    /**
     * The DI adopts a manual record with three essential objectives, their modules and hours.
     */
    public function adopt(): void {
        global $USER;
        \advanced_testcase::setUser($this->users['di']);
        $values = [
            'code' => 'PSI-2104 (ficticio)', 'program' => 'Psicología (ficticio)', 'hours' => '144', 'credits' => '3',
            'general' => 'Objetivo general ficticio.',
            'essentials' => "Comprender los fundamentos del aprendizaje (ficticio).\nAplicar teorías del aprendizaje (ficticio).\n"
                . 'Diseñar una intervención educativa (ficticio).',
            'transversals' => 'Comunicar con claridad (ficticio).',
            'modules' => implode("\n", [self::MODULES[0] . ' · Conductismo · Cognitivismo', self::MODULES[1],
                self::MODULES[2]]),
            'modulehours' => "48\n48\n48",
            'bibliography' => 'Autor ficticio (2020). Obra ficticia.',
        ];
        $fields = [];
        foreach (curricular_service::FIELDS as $key => $rule) {
            $fields[$key] = ['value' => $values[$key] ?? '', 'absent' => !isset($values[$key])];
        }
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string(['contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user', 'filearea' => 'draft', 'itemid' => $draftitemid, 'filepath' => '/',
            'filename' => 'Syllabus_ficticio.pdf'], '%PDF-1.4 ficticio');
        $id = (int)$this->project->id;
        curricular_service::save_draft($id, (int)$this->project()->revision, ['docversion' => 'v1 (ficticia)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $fields, 'draftitemid' => $draftitemid]);
        curricular_service::adopt_manual($id, (int)$this->project()->revision, (int)$this->template->id, true);
    }

    /**
     * The DI adopts (when not yet adopted) and starts the development.
     */
    public function start(): void {
        if (!curricular_service::adopted((int)$this->project->id)) {
            $this->adopt();
        }
        \advanced_testcase::setUser($this->users['di']);
        start_service::start((int)$this->project->id, (int)$this->project()->revision);
    }
}
