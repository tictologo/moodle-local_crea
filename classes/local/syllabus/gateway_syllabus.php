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

use local_syllabus\api\package;
use local_syllabus\api\request;
use local_syllabus\api\version;

/**
 * The gateway over the public API of local_syllabus, contract 1.3.0 (S4-1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gateway_syllabus implements gateway {
    /**
     * Whether the installed Syllabus serves the contract CREA needs.
     *
     * @return bool
     */
    public function compatible(): bool {
        return class_exists(version::class) && version::is_compatible(self::CONTRACT);
    }

    /**
     * Most items one call returns.
     *
     * @return int
     */
    public function page_size(): int {
        return request::MAX_ADMITTED;
    }

    /**
     * Admitted items after an admission cursor.
     *
     * @param int $after
     * @param int $serviceuserid
     * @return admission[]
     */
    public function admissions(int $after, int $serviceuserid): array {
        return array_map([self::class, 'convert'], request::get_admissions($after, $serviceuserid));
    }

    /**
     * Admitted items received since a time.
     *
     * @param int $since
     * @param int $afterid
     * @param int $serviceuserid
     * @return admission[]
     */
    public function admitted(int $since, int $afterid, int $serviceuserid): array {
        return array_map([self::class, 'convert'], request::get_admitted($since, $serviceuserid, $afterid));
    }

    /**
     * A version of the package of an admitted item.
     *
     * @param int $requestitemid
     * @param int $version
     * @param int $userid
     * @return package_copy
     */
    public function package(int $requestitemid, int $version, int $userid): package_copy {
        self::outside_transaction();
        $dto = package::get($requestitemid, $version, $userid);
        return new package_copy(
            $dto->requestitemid,
            $dto->requestcode,
            $dto->version,
            $dto->contenthash,
            $dto->intact,
            $dto->blocks,
            $dto->timecreated,
            $dto->syllabusrevid,
            $dto->files
        );
    }

    /**
     * Bytes of a file fixed in a version of the package.
     *
     * @param int $requestitemid
     * @param int $version
     * @param array $pinned
     * @param int $userid
     * @return string
     */
    public function package_file(int $requestitemid, int $version, array $pinned, int $userid): string {
        self::outside_transaction();
        return package::get_file(
            $requestitemid,
            $version,
            (string)$pinned['area'],
            (int)$pinned['itemid'],
            (string)$pinned['filepath'],
            (string)$pinned['filename'],
            $userid
        )->get_content();
    }

    /**
     * Convert a summary of Syllabus.
     *
     * @param \local_syllabus\api\dto\request_summary $summary
     * @return admission
     */
    private static function convert(\local_syllabus\api\dto\request_summary $summary): admission {
        return new admission(
            $summary->requestitemid,
            $summary->requestcode,
            $summary->unitid,
            $summary->subjectcode,
            $summary->interventiontype,
            $summary->timereceived,
            $summary->packageversion,
            $summary->admissioncursor
        );
    }

    /**
     * The package is read before CREA locks anything and never inside another transaction (S9-13).
     *
     * @throws \coding_exception inside a transaction.
     */
    private static function outside_transaction(): void {
        global $DB;

        if ($DB->is_transaction_started()) {
            throw new \coding_exception('The Syllabus package cannot be read inside a transaction');
        }
    }
}
