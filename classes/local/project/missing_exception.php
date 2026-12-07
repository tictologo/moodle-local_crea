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

namespace local_crea\local\project;

use local_crea\local\access\rule_exception;

/**
 * Rejection that names every missing datum, so the form can show them all at once (RF-C01-001, RF-C01-002).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class missing_exception extends rule_exception {
    /** @var string[] Codes of the missing data; each one has the string missing_<code>. */
    public readonly array $missing;

    /**
     * Constructor.
     *
     * @param string[] $missing Codes of the missing data.
     */
    public function __construct(array $missing) {
        $this->missing = array_values($missing);
        $labels = array_map(fn(string $code): string => get_string('missing_' . $code, 'local_crea'), $this->missing);
        parent::__construct('missing', implode(' ', $labels));
    }
}
