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
 * A version of the academic package of an admitted item, as CREA reads it (contract 1.3.0, package::get).
 *
 * CREA keeps its own value object so nothing outside the gateway depends on the DTO classes of Syllabus.
 * The whole object is what CREA fixes as the approved curricular archive (DT-1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package_copy {
    /**
     * Constructor.
     *
     * @param int $requestitemid Item, the integration key (D-048).
     * @param string $requestcode Code of the project in Syllabus (D-062).
     * @param int $version Version of the package.
     * @param string $contenthash SHA-256 that Syllabus fixed for the blocks.
     * @param bool $intact Whether the fingerprint matches the blocks.
     * @param array $blocks context, syllabus, relations, evaluation, inputs, request and traceability.
     * @param int $timecreated When Syllabus fixed the version.
     * @param int $syllabusrevid Revision of the syllabus fixed by the version.
     * @param array $files Files fixed: area, itemid, filepath, filename, contenthash (SHA-1), filesize and mimetype.
     */
    public function __construct(
        /** @var int Item, the integration key (D-048). */
        public readonly int $requestitemid,
        /** @var string Code of the project in Syllabus (D-062). */
        public readonly string $requestcode,
        /** @var int Version of the package. */
        public readonly int $version,
        /** @var string SHA-256 that Syllabus fixed for the blocks. */
        public readonly string $contenthash,
        /** @var bool Whether the fingerprint matches the blocks. */
        public readonly bool $intact,
        /** @var array The seven blocks. */
        public readonly array $blocks,
        /** @var int When Syllabus fixed the version. */
        public readonly int $timecreated,
        /** @var int Revision of the syllabus fixed by the version. */
        public readonly int $syllabusrevid,
        /** @var array Files fixed in the inputs block. */
        public readonly array $files,
    ) {
    }

    /**
     * The copy as an array, the content of the snapshot CREA fixes.
     *
     * @return array
     */
    public function to_array(): array {
        return [
            'requestitemid' => $this->requestitemid,
            'requestcode' => $this->requestcode,
            'version' => $this->version,
            'contenthash' => $this->contenthash,
            'intact' => $this->intact,
            'blocks' => $this->blocks,
            'timecreated' => $this->timecreated,
            'syllabusrevid' => $this->syllabusrevid,
            'files' => array_map(fn(array $f) => array_diff_key($f, ['url' => true]), $this->files),
        ];
    }
}
