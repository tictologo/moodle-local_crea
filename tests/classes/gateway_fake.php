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
use local_crea\local\syllabus\package_copy;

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

    /** @var package_copy[][] Fixed package versions by item, oldest first. */
    public array $packages = [];

    /** @var string[] Bytes of the fixed files by item, version and file name. */
    public array $filebytes = [];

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
     * Fix a fictitious version of the package of an item (VIR-024 «Psicología del aprendizaje», P7 canon).
     *
     * @param int $requestitemid
     * @param array $syllabus Overrides of the syllabus block.
     * @param string[] $files Fixed files: name => bytes.
     * @param bool $intact Whether Syllabus serves it as intact.
     * @return package_copy
     */
    public function fix_package(int $requestitemid, array $syllabus = [], array $files = [], bool $intact = true): package_copy {
        $version = count($this->packages[$requestitemid] ?? []) + 1;
        $objectives = [];
        $topics = [];
        $modules = [
            ['Fundamentos del aprendizaje', 'Comprender los fundamentos conceptuales del aprendizaje (ficticio).', 'understand'],
            ['Aplicación de teorías del aprendizaje', 'Aplicar las teorías del aprendizaje a situaciones educativas (ficticio).',
                'apply'],
            ['Diseño de una intervención educativa', 'Diseñar una intervención educativa fundamentada (ficticio).', 'create'],
        ];
        foreach ($modules as $i => [$title, $statement, $level]) {
            $key = 'fict-obj-' . ($i + 1);
            $objectives[] = ['logicalkey' => $key, 'objectivetype' => 'essential', 'statement' => $statement,
                'description' => null, 'cognitivelevel' => $level, 'sortorder' => $i + 1];
            $topics[] = ['logicalkey' => 'fict-top-' . ($i + 1), 'parent' => null, 'number' => (string)($i + 1),
                'title' => $title, 'final' => false, 'objectives' => [$key]];
            $topics[] = ['logicalkey' => 'fict-top-' . ($i + 1) . '-1', 'parent' => 'fict-top-' . ($i + 1),
                'number' => ($i + 1) . '.1', 'title' => 'Tema ficticio ' . ($i + 1) . '.1', 'final' => true, 'objectives' => []];
        }
        $objectives[] = ['logicalkey' => 'fict-obj-t1', 'objectivetype' => 'transversal',
            'statement' => 'Comunicar ideas con claridad y de forma ética (ficticio).', 'description' => null,
            'cognitivelevel' => null, 'sortorder' => 4];
        $pinned = [];
        foreach ($files as $name => $bytes) {
            $pinned[] = ['area' => 'resource', 'itemid' => count($pinned) + 1, 'filepath' => '/', 'filename' => $name,
                'contenthash' => sha1($bytes), 'filesize' => strlen($bytes), 'mimetype' => mimeinfo('type', $name)];
            $this->filebytes[$requestitemid][$version][$name] = $bytes;
        }
        $blocks = [
            'context' => ['ownerunit' => ['code' => 'FICT-PSI', 'name' => 'Facultad de Psicología (ficticia)', 'type' => 'faculty'],
                'contexts' => [['program' => ['code' => 'FICT-P', 'name' => 'Psicología (ficticio)', 'type' => 'program']]]],
            'syllabus' => $syllabus + [
                'syllabusrevid' => 900 + $version,
                'code' => 'PSI-2104',
                'name' => 'Psicología del aprendizaje (ficticio)',
                'label' => 'PSI-2104 rev. A' . $version,
                'credits' => 3,
                'totalhours' => 144,
                'justification' => 'Justificación ficticia para pruebas.',
                'methodology' => 'Metodología ficticia para pruebas.',
                'objectives' => $objectives,
            ],
            'relations' => ['topics' => $topics, 'sources' => [['logicalkey' => 'fict-src-1',
                'description' => 'Referencia ficticia (2026).', 'classification' => 'basic', 'url' => null, 'topics' => []]],
                'outcomes' => []],
            'evaluation' => ['horizon' => 'Horizonte evaluativo ficticio.', 'strategies' => []],
            'inputs' => ['deliveries' => []],
            'request' => [],
            'traceability' => ['syllabusrevid' => 900 + $version],
        ];
        $copy = new package_copy(
            $requestitemid,
            'SOL-FICT-' . $requestitemid,
            $version,
            hash('sha256', json_encode($blocks)),
            $intact,
            $blocks,
            time(),
            900 + $version,
            $pinned
        );
        $this->packages[$requestitemid][] = $copy;
        return $copy;
    }

    /**
     * A version of the package.
     *
     * @param int $requestitemid
     * @param int $version
     * @param int $userid
     * @return package_copy
     */
    public function package(int $requestitemid, int $version, int $userid): package_copy {
        global $DB;
        // CREA never reads Syllabus inside its own transaction (contract 1.3.0, S9-4).
        if ($DB->is_transaction_started()) {
            throw new \coding_exception('Syllabus read inside a transaction');
        }
        $this->calls[] = ['package', $requestitemid, $version, $userid];
        $this->check();
        $list = $this->packages[$requestitemid] ?? [];
        $copy = $version > 0 ? ($list[$version - 1] ?? null) : (end($list) ?: null);
        if (!$copy) {
            throw new \local_syllabus\local\access\access_denied_exception();
        }
        return $copy;
    }

    /**
     * Bytes of a fixed file.
     *
     * @param int $requestitemid
     * @param int $version
     * @param array $pinned
     * @param int $userid
     * @return string
     */
    public function package_file(int $requestitemid, int $version, array $pinned, int $userid): string {
        global $DB;
        if ($DB->is_transaction_started()) {
            throw new \coding_exception('Syllabus read inside a transaction');
        }
        $this->calls[] = ['package_file', $requestitemid, $version, $userid];
        $this->check();
        $bytes = $this->filebytes[$requestitemid][$version][$pinned['filename']] ?? null;
        if ($bytes === null) {
            throw new \local_syllabus\local\access\access_denied_exception();
        }
        return $bytes;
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
