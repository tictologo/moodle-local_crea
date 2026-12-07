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

use local_crea\local\project\portfolio;

/**
 * Block «Requiere decisión» (P1, P2 tpl-decision_block): pending requests of the visible projects,
 * who asks, who decides and «Revisar decisión»; «Ver resueltas» with their resolution.
 *
 * Only requests of active projects count, as the indicator «Decisiones pendientes» (same cut, RF-C01-006).
 * Requests of suspended or cancelled projects stay kept and paused. Reading never resolves (RN-012).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decisions_block {
    /**
     * Export for local_crea/decisions_block.
     *
     * @param \stdClass[] $projects Visible projects keyed by id.
     * @param int $userid Viewer.
     * @param bool $onlymine Show only what the viewer decides («Requiere tu decisión»).
     * @param \stdClass|null $data Reading shared with the indicators ({@see portfolio::load()}); loaded when null.
     * @return array|null Null when the block has nothing to show in «mine».
     */
    public static function export(array $projects, int $userid, bool $onlymine = false, ?\stdClass $data = null): ?array {
        $data = $data ?? portfolio::load($projects);
        $items = [];
        foreach ($data->pending ?? [] as $decision) {
            $can = decision_view::can_decide($decision, $userid);
            if ($onlymine && !$can) {
                continue;
            }
            $sheet = decision_view::export($decision, $projects[(int)$decision->projectid]);
            $items[] = $sheet + [
                'modalid' => 'local-crea-dec-' . (int)$decision->id,
                'projectid' => (int)$decision->projectid,
                'candecide' => $can,
                'action' => $decision->kind === 'general' ? 'local_crea-decide' : 'local_crea-decideinst',
            ];
        }
        $resolved = [];
        foreach ($data->resolved as $decision) {
            if ($onlymine && (int)$decision->decidedby !== $userid) {
                continue;
            }
            $resolved[] = decision_view::export($decision, $projects[(int)$decision->projectid]);
        }
        if ($onlymine && !$items && !$resolved) {
            return null;
        }
        return [
            'title' => get_string($onlymine ? 'dec_block_mine' : 'dec_block', 'local_crea'),
            'countline' => get_string(count($items) === 1 ? 'dec_block_count_one' : 'dec_block_count', 'local_crea', count($items)),
            'items' => $items,
            'hasitems' => (bool)$items,
            'resolved' => $resolved,
            'resolvedcount' => count($resolved),
            'resolvedid' => 'local-crea-dec-resolved' . ($onlymine ? '-mine' : ''),
        ];
    }
}
