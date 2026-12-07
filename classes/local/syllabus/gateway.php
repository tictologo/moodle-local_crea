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
 * What CREA asks of Syllabus (T1 «Adaptador de Syllabus», contract 1.3.0).
 *
 * gateway_syllabus calls the public API of local_syllabus; tests replace it through \core\di with a
 * double. Nothing in CREA reads the tables of Syllabus (contract §1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface gateway {
    /** @var string Contract version CREA was built against. */
    public const CONTRACT = '1.3.0';

    /**
     * Whether the installed Syllabus serves the contract CREA needs.
     *
     * @return bool
     */
    public function compatible(): bool;

    /**
     * Most items one call returns; a full page means there may be more.
     *
     * @return int
     */
    public function page_size(): int;

    /**
     * Admitted items after an admission cursor, in order of admission (request::get_admissions).
     *
     * @param int $after Last admissioncursor kept; 0 for all.
     * @param int $serviceuserid Service user with local/syllabus:readadmitted.
     * @return admission[]
     * @throws \moodle_exception When Syllabus denies the service user.
     */
    public function admissions(int $after, int $serviceuserid): array;

    /**
     * Admitted items received since a time, for the full reconciliation (request::get_admitted).
     *
     * @param int $since Lower bound of timereceived, inclusive.
     * @param int $afterid Items of that same time with a greater id only.
     * @param int $serviceuserid Service user with local/syllabus:readadmitted.
     * @return admission[]
     * @throws \moodle_exception When Syllabus denies the service user.
     */
    public function admitted(int $since, int $afterid, int $serviceuserid): array;

    /**
     * A version of the package of an admitted item, on behalf of a person (package::get).
     *
     * Never call it inside a CREA transaction: Syllabus records the reading in its own history.
     *
     * @param int $requestitemid Item.
     * @param int $version Version; 0 for the latest.
     * @param int $userid Person on whose behalf CREA reads (the DI who adopts).
     * @return package_copy
     * @throws \moodle_exception When Syllabus denies the reading, the version is missing or it is altered.
     */
    public function package(int $requestitemid, int $version, int $userid): package_copy;

    /**
     * Bytes of a file fixed in a version of the package (package::get_file), checked by Syllabus against its fingerprint.
     *
     * @param int $requestitemid Item.
     * @param int $version Version that lists the file.
     * @param array $pinned area, itemid, filepath and filename, as the package fixed them.
     * @param int $userid Person on whose behalf CREA reads.
     * @return string
     * @throws \moodle_exception When Syllabus denies it or the file changed.
     */
    public function package_file(int $requestitemid, int $version, array $pinned, int $userid): string;
}
