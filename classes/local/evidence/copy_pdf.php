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

namespace local_crea\local\evidence;

use local_crea\local\validation\validation_service as val;

/**
 * PDF of a fixed copy (DT-2, S16-6): generated at download from the canonical snapshot and never stored.
 *
 * The file is reached through {@see file_access::resolve()}, so the PDF has exactly the authority, the
 * draft rule and the integrity check of the JSON copy: a damaged copy is never rendered and records its
 * «file_altered» alert.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class copy_pdf {
    /** @var string[] Name of the copy of a component as P6 shows it. */
    private const COPIES = ['presentation' => 'Presentacion', 'evaluation' => 'Evaluacion', 'guide' => 'Guia'];

    /** @var array[] Positional route items of a component copy (validation_service::component_content()). */
    private const ITEMS = [
        'presentation' => ['uuid', 'moment', 'title', 'hours'],
        'guide' => ['uuid', 'moment', 'title', 'orientation'],
        'evaluation' => ['uuid', 'moment', 'title', 'evaluative', 'contributions'],
    ];

    /** @var string[] Keys whose integer values are hundredths (hours and weights, S12-1 and S13). */
    private const HUNDREDTHS = ['hours', 'weight'];

    /**
     * The fixed copy behind a snapshot file, if the user may download it.
     *
     * @param int $fileid Row of local_crea_file with purpose «snapshot».
     * @param int $userid
     * @return array|null [version row, project row, decoded content], or null for «not found».
     */
    public static function resolve(int $fileid, int $userid): ?array {
        global $DB;

        $row = $DB->get_record('local_crea_file', ['id' => $fileid]);
        if (!$row || $row->purpose !== 'snapshot' || $row->objecttype !== 'version') {
            return null;
        }
        $file = file_access::resolve(\context_system::instance(), 'snapshot', [$fileid, (string)$row->filename], $userid);
        if (!$file) {
            return null;
        }
        $version = $DB->get_record('local_crea_version', ['id' => (int)$row->objectid]);
        $json = $file->get_content();
        // The copy is the one its version names: same fingerprint in the act, the row and the bytes (RN-010).
        // The same single criterion of a damaged copy as validation (snapshot::verify): the JSON of the row, the
        // file row and its bytes must all match (Codex F7 H6, S18-9).
        if (
            !$version || (int)$version->projectid !== (int)$row->projectid
            || !hash_equals((string)$version->sha256, hash('sha256', $json))
            || !snapshot::verify($version)
        ) {
            return null;
        }
        $project = $DB->get_record('local_crea_project', ['id' => (int)$version->projectid], '*', MUST_EXIST);
        return [$version, $project, json_decode($json, true, 512, JSON_THROW_ON_ERROR)];
    }

    /**
     * Name of the copy as P6 shows it: CODE_M1_Diseno_v2, CODE_Presentacion_v1, CODE_Recurso7_v1.
     *
     * @param \stdClass $version
     * @param \stdClass $project
     * @param array $content
     * @return string
     */
    public static function name(\stdClass $version, \stdClass $project, array $content): string {
        global $DB;

        $type = (string)$version->objecttype;
        if ($type === 'module') {
            $module = $DB->get_record('local_crea_module', ['id' => (int)$version->objectid]);
            $n = (int)($content['module']['position'] ?? 0);
            if ($module && $module->status === 'active') {
                // The number the module has today, as the table of versions shows it.
                $n = 1 + $DB->count_records_select(
                    'local_crea_module',
                    "projectid = :p AND status = 'active' AND (sortorder < :s OR (sortorder = :s2 AND id < :id))",
                    ['p' => (int)$project->id, 's' => (int)$module->sortorder, 's2' => (int)$module->sortorder,
                        'id' => (int)$module->id]
                );
            }
            $object = 'M' . $n . '_Diseno';
        } else if ($type === 'component') {
            $kind = (string)$DB->get_field('local_crea_component', 'kind', ['id' => (int)$version->objectid]);
            $object = self::COPIES[$kind] ?? 'Componente' . (int)$version->objectid;
        } else if ($type === 'structure') {
            $object = 'Estructura';
        } else {
            $object = 'Recurso' . (int)$version->objectid;
        }
        return val::copy_name((string)$project->code, $object, (int)$version->version);
    }

    /**
     * Render the PDF of a fixed copy.
     *
     * @param \stdClass $version
     * @param \stdClass $project
     * @param array $content
     * @return string PDF bytes.
     */
    public static function render(\stdClass $version, \stdClass $project, array $content): string {
        global $CFG, $DB;
        require_once($CFG->libdir . '/pdflib.php');

        $name = self::name($version, $project, $content);
        $by = $DB->get_record('user', ['id' => (int)$version->presentedby]);
        $rows = [
            get_string('copy_pdf_project', 'local_crea') => s($project->code . ' · ' . $project->title),
            get_string('copy_pdf_version', 'local_crea') => 'v' . (int)$version->version,
            get_string('copy_pdf_presented', 'local_crea') => s(($by ? fullname($by) : '—') . ' · '
                . userdate((int)$version->timepresented, get_string('strftimedatetimeshort', 'langconfig'))),
            get_string('copy_pdf_class', 'local_crea') => s(self::label('copy_class_', (string)$version->changeclass)),
            get_string('copy_pdf_hash', 'local_crea') => '<span style="font-family:courier">' . s($version->sha256) . '</span>',
        ];
        $head = '';
        foreach ($rows as $label => $value) {
            $head .= '<tr><td width="28%"><b>' . s($label) . '</b></td><td width="72%">' . $value . '</td></tr>';
        }

        $pdf = new \pdf('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetTitle($name);
        $pdf->SetSubject(get_string('copy_pdf_subject', 'local_crea'));
        $pdf->SetCreator(get_string('pluginname', 'local_crea'));
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetFont('freesans', '', 9);
        $pdf->AddPage();
        $html = '<h1 style="font-size:14pt">' . s($name) . '</h1>'
            . '<table cellpadding="3" border="0">' . $head . '</table>'
            . '<p style="font-size:8pt;color:#555">' . s(get_string('copy_pdf_note', 'local_crea')) . '</p>'
            . '<h2 style="font-size:11pt">' . s(get_string('copy_pdf_content', 'local_crea')) . '</h2>'
            . self::tree($content, '', (string)($content['component'] ?? ''));
        $pdf->writeHTML($html, true, false, true, false, '');
        return $pdf->Output($name . '.pdf', 'S');
    }

    /**
     * Everything the validators saw, in the order of the canonical copy: a map is a table of labelled
     * values, a list is numbered. Nothing is left out or summarised.
     *
     * @param mixed $value
     * @param string $key Key of the value, to format hundredths.
     * @param string $component Kind of a component copy, whose route items are positional lists.
     * @return string HTML for TCPDF.
     */
    public static function tree($value, string $key = '', string $component = ''): string {
        if (!is_array($value)) {
            return self::scalar($value, $key);
        }
        if ($value === []) {
            return '—';
        }
        if (array_is_list($value)) {
            $items = '';
            $labels = $key === 'items' ? (self::ITEMS[$component] ?? null) : null;
            foreach ($value as $i => $item) {
                // A positional route item is shown with its names, so hours and weights read in units; the copy
                // itself (and its fingerprint) stays as it was fixed.
                if ($labels && is_array($item) && array_is_list($item) && count($item) === count($labels)) {
                    $item = array_combine($labels, $item);
                }
                $items .= '<tr><td width="6%">' . ($i + 1) . '.</td><td width="94%">' . self::tree($item, $key, $component)
                    . '</td></tr>';
            }
            return '<table cellpadding="2" border="0">' . $items . '</table>';
        }
        $rows = '';
        foreach ($value as $k => $item) {
            // A map of contributions is keyed by objective identity: its values are weights.
            $child = $key === 'contributions' ? 'weight' : (string)$k;
            $rows .= '<tr><td width="28%" style="color:#333"><b>' . s(self::label('copy_key_', (string)$k)) . '</b></td>'
                . '<td width="72%">' . self::tree($item, $child, $component) . '</td></tr>';
        }
        return '<table cellpadding="2" border="1" style="border-color:#bbb">' . $rows . '</table>';
    }

    /**
     * One value as text.
     *
     * @param mixed $value
     * @param string $key
     * @return string
     */
    private static function scalar($value, string $key): string {
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_bool($value)) {
            return get_string($value ? 'yes' : 'no');
        }
        if (is_int($value) && in_array($key, self::HUNDREDTHS, true)) {
            return format_float($value / 100, 2, true, true);
        }
        return nl2br(s((string)$value));
    }

    /**
     * Readable label of a key or a code, the key itself when it has none.
     *
     * @param string $prefix
     * @param string $key
     * @return string
     */
    private static function label(string $prefix, string $key): string {
        $id = $prefix . $key;
        return get_string_manager()->string_exists($id, 'local_crea') ? get_string($id, 'local_crea') : $key;
    }
}
