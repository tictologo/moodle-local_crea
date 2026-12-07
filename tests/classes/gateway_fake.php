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

use local_crea\local\syllabus\admission;
use local_crea\local\syllabus\gateway;

/**
 * Double of Syllabus for the tests (T1 «Adaptador de Syllabus»). Items are fictitious.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gateway_fake implements gateway {
    /** @var admission[] Admitted items, in order of admission. */
    public array $items = [];

    /** @var int Page size. */
    public int $pagesize = 500;

    /** @var bool Whether the contract is served. */
    public bool $compatible = true;

    /** @var bool Whether Syllabus denies the service user. */
    public bool $deny = false;

    /** @var array[] Calls received: [method, after or since, afterid, userid]. */
    public array $calls = [];

    /**
     * Add an admitted item.
     *
     * @param int $requestitemid
     * @param int $unitid
     * @param int $timereceived
     * @param string $subjectcode
     * @return admission
     */
    public function admit(int $requestitemid, int $unitid, int $timereceived, string $subjectcode = '10401'): admission {
        $cursor = count($this->items) + 1;
        $admission = new admission(
            $requestitemid,
            'SOL-FICT-' . $requestitemid,
            $unitid,
            $subjectcode,
            'full',
            $timereceived,
            1,
            $cursor
        );
        $this->items[] = $admission;
        return $admission;
    }

    /**
     * Whether the contract is served.
     *
     * @return bool
     */
    public function compatible(): bool {
        return $this->compatible;
    }

    /**
     * Page size.
     *
     * @return int
     */
    public function page_size(): int {
        return $this->pagesize;
    }

    /**
     * Admitted items after a cursor.
     *
     * @param int $after
     * @param int $serviceuserid
     * @return admission[]
     */
    public function admissions(int $after, int $serviceuserid): array {
        $this->calls[] = ['admissions', $after, 0, $serviceuserid];
        $this->check();
        $list = array_values(array_filter($this->items, fn(admission $a) => $a->admissioncursor > $after));
        return array_slice($list, 0, $this->pagesize);
    }

    /**
     * Admitted items since a time.
     *
     * @param int $since
     * @param int $afterid
     * @param int $serviceuserid
     * @return admission[]
     */
    public function admitted(int $since, int $afterid, int $serviceuserid): array {
        $this->calls[] = ['admitted', $since, $afterid, $serviceuserid];
        $this->check();
        $list = array_values(array_filter($this->items, fn(admission $a) => $a->timereceived > $since
            || ($a->timereceived === $since && $a->requestitemid > $afterid)));
        usort($list, fn($a, $b) => [$a->timereceived, $a->requestitemid] <=> [$b->timereceived, $b->requestitemid]);
        return array_slice($list, 0, $this->pagesize);
    }

    /**
     * Throw the denial of Syllabus when asked to.
     */
    private function check(): void {
        if ($this->deny) {
            throw new \local_syllabus\local\access\access_denied_exception();
        }
    }
}
