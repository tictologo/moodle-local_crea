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
 * Incompatibilities between functions in the same project (RN-005, RN-006, RF-C01-004).
 *
 * Pure rules, without database access, so the same check runs when assigning and again when
 * executing each act (an assignment may change between opening a form and saving it).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class incompatibility {
    /** @var string Instructional designer. */
    public const DI = 'di';
    /** @var string Disciplinary expert. */
    public const EXPERT = 'expert';
    /** @var string Designated supervisor. */
    public const SUPERVISOR = 'supervisor';
    /** @var string Experiencia Virtual. */
    public const EV = 'ev';
    /** @var string Scope leader (enablement only, never a project assignment). */
    public const LEADER = 'leader';

    /** @var string[] Functions that can be assigned in a project. */
    public const PROJECT_FUNCS = [self::DI, self::EXPERT, self::SUPERVISOR, self::EV];

    /** @var string[] Functions a person can be enabled for in a scope. */
    public const ENABLE_FUNCS = [self::LEADER, self::DI, self::EXPERT, self::SUPERVISOR, self::EV];

    /** @var string[] Functions that validate or receive: never held by whoever designed (RN-009). */
    public const VALIDATOR_FUNCS = [self::EXPERT, self::SUPERVISOR, self::EV];

    /**
     * Whether a set of functions held at once by one person in one project is admissible.
     *
     * @param string[] $funcs Current functions of the person in the project.
     * @param bool $combined Whether the expert + supervisor combination was assigned expressly with competence.
     * @return string|null Null when admissible, otherwise the rule code.
     */
    public static function check(array $funcs, bool $combined): ?string {
        $funcs = array_values(array_unique($funcs));
        if (count($funcs) <= 1) {
            return null;
        }
        if (in_array(self::DI, $funcs, true) || in_array(self::EV, $funcs, true)) {
            return 'incompatible';
        }
        // Only expert + supervisor remain: the single admissible combination (RN-006).
        sort($funcs);
        if ($funcs === [self::EXPERT, self::SUPERVISOR]) {
            return $combined ? null : 'competencerequired';
        }
        return 'incompatible';
    }
}
