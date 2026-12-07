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

namespace local_crea\local\syllabus;

/**
 * An admitted request item as CREA reads it from Syllabus (contract 1.3.0, request_summary).
 *
 * CREA keeps its own value object so nothing outside the gateway depends on the DTO classes of Syllabus.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class admission {
    /**
     * Constructor.
     *
     * @param int $requestitemid Item, the integration key (D-048).
     * @param string $requestcode Code of the project in Syllabus (D-062).
     * @param int $unitid Owner unit in Syllabus (DT-4).
     * @param string $subjectcode Code of the subject.
     * @param string $interventiontype Type of intervention (RN-SOL-21).
     * @param int $timereceived Complete reception: the only order of the queue (D-031).
     * @param int $packageversion Current version of the package.
     * @param int $admissioncursor Technical cursor of the admission (contract 1.3.0, D-091 b).
     */
    public function __construct(
        /** @var int Item, the integration key (D-048). */
        public readonly int $requestitemid,
        /** @var string Code of the project in Syllabus (D-062). */
        public readonly string $requestcode,
        /** @var int Owner unit in Syllabus (DT-4). */
        public readonly int $unitid,
        /** @var string Code of the subject. */
        public readonly string $subjectcode,
        /** @var string Type of intervention (RN-SOL-21). */
        public readonly string $interventiontype,
        /** @var int Complete reception: the only order of the queue (D-031). */
        public readonly int $timereceived,
        /** @var int Current version of the package. */
        public readonly int $packageversion,
        /** @var int Technical cursor of the admission (contract 1.3.0, D-091 b). */
        public readonly int $admissioncursor,
    ) {
    }
}
