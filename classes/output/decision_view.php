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

namespace local_crea\output;

use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;

/**
 * Sheet of one decision, pending or resolved (P2 tpl-decision): who asks, who decides, reason and
 * impact, current situation → if authorised, evidence and the recorded resolution.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decision_view {
    /** @var string[] Pill class by status. */
    private const PILLS = ['pending' => 'local-crea-pill-amber', 'authorized' => 'local-crea-pill-green',
        'applied' => 'local-crea-pill-green', 'rejected' => 'local-crea-pill-red', 'obsolete' => '', 'void' => ''];

    /**
     * Code shown for a decision (P1/P2 «DEC-001»).
     *
     * @param \stdClass $decision
     * @return string
     */
    public static function code(\stdClass $decision): string {
        return 'DEC-' . str_pad((string)(int)$decision->id, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Title of a decision.
     *
     * @param \stdClass $decision
     * @return string
     */
    public static function title(\stdClass $decision): string {
        $payload = json_decode((string)$decision->payload, true) ?: [];
        switch ($decision->kind) {
            case 'general':
                return get_string('dec_title_general', 'local_crea', commitments_view::date((int)$decision->targetdate));
            case 'reopen':
                return get_string(
                    'dec_title_reopen',
                    'local_crea',
                    get_string('inst_scope_' . ($payload['scope'] ?? 'module'), 'local_crea')
                );
            default:
                $key = 'dec_title_' . $decision->kind;
                return get_string_manager()->string_exists($key, 'local_crea') ? get_string($key, 'local_crea')
                    : (string)$decision->kind;
        }
    }

    /**
     * Export one decision for local_crea/decision_card.
     *
     * @param \stdClass $decision
     * @param \stdClass|null $project
     * @return array
     */
    public static function export(\stdClass $decision, ?\stdClass $project = null): array {
        global $DB;

        $project = $project ?? $DB->get_record('local_crea_project', ['id' => $decision->projectid], '*', MUST_EXIST);
        $payload = json_decode((string)$decision->payload, true) ?: [];
        $proposer = \core_user::get_user((int)$decision->proposerid);
        $func = self::func_of((int)$decision->projectid, (int)$decision->proposerid);
        $files = self::file_links($payload['files'] ?? []);
        $now = commitments_view::situation($project);
        $then = '';
        if ($decision->kind === 'general') {
            $general = $DB->get_record('local_crea_commitment', ['projectid' => $decision->projectid, 'kind' => 'general',
                'status' => 'agreed'], '*', IGNORE_MULTIPLE);
            $now = $general ? commitments_view::date((int)$general->datecurrent) : '';
            $then = commitments_view::date((int)$decision->targetdate);
        } else if (in_array($decision->kind, ['suspend', 'cancel'], true)) {
            $then = get_string('mgmt_' . ($decision->kind === 'suspend' ? 'suspended' : 'cancelled'), 'local_crea');
        }
        $resolved = $decision->status !== 'pending';
        $decider = $resolved ? \core_user::get_user((int)$decision->decidedby) : null;
        return [
            'id' => (int)$decision->id,
            'code' => self::code($decision),
            'title' => self::title($decision),
            'project' => format_string($project->title, true, ['escape' => false]),
            'projectcode' => (string)$project->code,
            'status' => get_string('dec_status_' . $decision->status, 'local_crea'),
            'pill' => self::PILLS[$decision->status] ?? '',
            'by' => ($proposer ? fullname($proposer) : get_string('unknownuser')) . ' · '
                . get_string('func_' . $func, 'local_crea'),
            'created' => commitments_view::date((int)$decision->timecreated),
            'who' => $decision->kind === 'nomatch' ? get_string('dec_who_leader', 'local_crea')
                : self::decider_name((int)$decision->projectid),
            'reason' => format_string($decision->reason, true, ['escape' => false]),
            'proposal' => format_string((string)($payload['proposal'] ?? ''), true, ['escape' => false]),
            'detail' => isset($payload['detail']) && $payload['detail'] !== ''
                ? format_string((string)$payload['detail'], true, ['escape' => false]) : '',
            'files' => $files,
            'hasfiles' => (bool)$files,
            'now' => $now,
            'then' => $then,
            'hascmp' => $then !== '',
            'resolved' => $resolved,
            'decidedby' => $decider ? fullname($decider) : '',
            'decidedat' => $resolved ? commitments_view::date((int)$decision->timedecided) : '',
            'conditions' => $resolved ? format_string((string)$decision->conditions, true, ['escape' => false]) : '',
            'effect' => $resolved ? get_string('dec_effect_' . $decision->status, 'local_crea') : '',
            'paused' => !$resolved && $project->mgmtstate !== 'active',
        ];
    }

    /**
     * Name of the designated supervisor who decides (D5), or «Por designar».
     *
     * @param int $projectid
     * @return string
     */
    public static function decider_name(int $projectid): string {
        global $DB;

        $now = time();
        $records = $DB->get_records_select(
            'local_crea_assignment',
            'projectid = :pid AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['pid' => $projectid, 'func' => inc::SUPERVISOR, 'now1' => $now, 'now2' => $now],
            'id ASC',
            'id, userid',
            0,
            1
        );
        $record = $records ? reset($records) : null;
        $user = $record ? \core_user::get_user((int)$record->userid) : null;
        return $user ? fullname($user) . ' · ' . get_string('func_supervisor', 'local_crea')
            : get_string('commitments_todesignate', 'local_crea');
    }

    /**
     * Function under which a person acted in a project: the assignment, or leader of the scope.
     *
     * @param int $projectid
     * @param int $userid
     * @return string
     */
    private static function func_of(int $projectid, int $userid): string {
        global $DB;

        $func = $DB->get_field_sql(
            'SELECT func FROM {local_crea_assignment} WHERE projectid = :pid AND userid = :uid ORDER BY id DESC',
            ['pid' => $projectid, 'uid' => $userid],
            IGNORE_MULTIPLE
        );
        return $func ?: inc::LEADER;
    }

    /**
     * Whether the user may decide the decision now.
     *
     * @param \stdClass $decision
     * @param int $userid
     * @return bool
     */
    public static function can_decide(\stdClass $decision, int $userid): bool {
        return $decision->status === 'pending'
            && access_service::can(
                \local_crea\local\decision\decision_service::deciding_action($decision),
                (int)$decision->projectid,
                0,
                $userid
            );
    }

    /**
     * Download links of the evidence cited by a request; the file area checks access again.
     *
     * @param array $files Each with id and filename, as the request stored them.
     * @return array[] Each with name and url.
     */
    public static function file_links(array $files): array {
        $links = [];
        foreach ($files as $file) {
            $links[] = ['name' => (string)$file['filename'], 'url' => \moodle_url::make_pluginfile_url(
                \context_system::instance()->id,
                'local_crea',
                'evidence',
                (int)$file['id'],
                '/',
                $file['filename'],
                true
            )->out(false)];
        }
        return $links;
    }
}
