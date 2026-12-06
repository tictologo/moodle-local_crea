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
 * What access_service granted: who acts, in which function and under which authority.
 *
 * Domain services copy it into the act they write, so every act keeps person, function and the
 * enablement or assignment that authorised it (RN-007).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class grant {
    /** @var string Action authorised. */
    public readonly string $action;
    /** @var string Function used: leader, di, expert, supervisor or ev. */
    public readonly string $func;
    /** @var int Actor. */
    public readonly int $userid;
    /** @var int Scope of the action. */
    public readonly int $scopeid;
    /** @var int|null Project, null for scope-level actions. */
    public readonly ?int $projectid;
    /** @var int|null Assignment that authorised it, if any. */
    public readonly ?int $assignmentid;
    /** @var int|null Enablement that authorised it. */
    public readonly ?int $enablementid;

    /**
     * Constructor.
     *
     * @param string $action Action authorised.
     * @param string $func Function used.
     * @param int $userid Actor.
     * @param int $scopeid Scope of the action.
     * @param int|null $projectid Project, null for scope-level actions.
     * @param int|null $assignmentid Assignment that authorised it, if any.
     * @param int|null $enablementid Enablement that authorised it.
     */
    public function __construct(
        string $action,
        string $func,
        int $userid,
        int $scopeid,
        ?int $projectid,
        ?int $assignmentid,
        ?int $enablementid
    ) {
        $this->action = $action;
        $this->func = $func;
        $this->userid = $userid;
        $this->scopeid = $scopeid;
        $this->projectid = $projectid;
        $this->assignmentid = $assignmentid;
        $this->enablementid = $enablementid;
    }

    /**
     * Fields of an act that identify the actor.
     *
     * @return array
     */
    public function act_fields(): array {
        return [
            'projectid' => $this->projectid,
            'scopeid' => $this->scopeid,
            'func' => $this->func,
            'userid' => $this->userid,
            'assignmentid' => $this->assignmentid,
            'enablementid' => $this->enablementid,
        ];
    }
}
