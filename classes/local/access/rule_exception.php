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

namespace local_crea\local\access;

/**
 * A business rule rejected an action that the actor was authorised to attempt.
 *
 * Only thrown after access_service has authorised the actor, so the message may name the rule
 * without leaking anything the actor cannot already see.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rule_exception extends \moodle_exception {
    /** @var string Rule code, also the language string suffix (rule_<code>). */
    public readonly string $rule;

    /**
     * Constructor.
     *
     * @param string $rule Rule code: selfassign, incompatible, historicalauthor, notenabled, duplicate,
     *        reasonrequired, competencerequired, stale, invalidfunc, alreadyended, alreadyrevoked,
     *        missing, notinitiative.
     * @param mixed $a Data for the language string.
     */
    public function __construct(string $rule, $a = null) {
        $this->rule = $rule;
        parent::__construct('rule_' . $rule, 'local_crea', '', $a);
    }
}
