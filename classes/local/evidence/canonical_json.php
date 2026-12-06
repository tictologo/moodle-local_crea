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

/**
 * Canonical JSON used for every fingerprint of CREA (acts now, snapshots in S3).
 *
 * Keys are sorted recursively, output is UTF-8 without escaped slashes or unicode and without
 * spaces, so the same data always yields the same bytes and the same SHA-256 (T1, DT-2).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class canonical_json {
    /**
     * Encode a value as canonical JSON.
     *
     * @param mixed $value Scalar, array or object.
     * @return string
     */
    public static function encode($value): string {
        return json_encode(
            self::normalise($value),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
        );
    }

    /**
     * SHA-256 of the canonical JSON of a value.
     *
     * @param mixed $value
     * @return string 64 lowercase hex characters.
     */
    public static function sha256($value): string {
        return hash('sha256', self::encode($value));
    }

    /**
     * Sort keys of associative arrays recursively; lists keep their order.
     *
     * @param mixed $value
     * @return mixed
     */
    private static function normalise($value) {
        $isobject = is_object($value);
        if ($isobject) {
            $value = get_object_vars($value);
        }
        if (!is_array($value)) {
            return $value;
        }
        $islist = !$isobject && array_is_list($value);
        $out = [];
        foreach ($value as $key => $item) {
            $out[$key] = self::normalise($item);
        }
        if (!$islist) {
            ksort($out, SORT_STRING);
            return (object)$out;
        }
        return $out;
    }
}
