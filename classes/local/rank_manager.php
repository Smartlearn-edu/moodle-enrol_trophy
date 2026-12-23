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

namespace enrol_trophy\local;

use cache;
use stdClass;

/**
 * Ledger-powered Levels, XP & Course Leaderboard Engine (Free Community Edition).
 *
 * Computes non-depleting XP/levels and privacy-safe opt-in Course leaderboards
 * with zero N+1 queries.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rank_manager {
    /** @var string Default 7-tier level threshold definition. */
    public const DEFAULT_THRESHOLDS =
        "0:Novice\n100:Apprentice\n300:Achiever\n700:Specialist\n1500:Expert\n3000:Master\n6000:Grandmaster";

    /**
     * Check whether leaderboards are enabled site-wide (opt-in, OFF by default).
     *
     * @return bool
     */
    public static function is_leaderboard_enabled(): bool {
        return !empty(get_config('enrol_trophy', 'enable_leaderboard'));
    }

    /**
     * Parse fixed default 7-tier level thresholds sorted ascending by XP.
     *
     * @return array[] Array of ['level' => int, 'xp' => float, 'title' => string].
     */
    public static function parse_level_thresholds(): array {
        $items = [];
        $lines = preg_split('/\r\n|\r|\n/', self::DEFAULT_THRESHOLDS);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, ':') === false) {
                continue;
            }
            [$xpraw, $title] = explode(':', $line, 2);
            $xp = max(0.0, (float)trim($xpraw));
            $title = trim($title);
            if ($title === '') {
                continue;
            }
            $items[(string)$xp] = ['xp' => $xp, 'title' => $title];
        }

        usort($items, static fn(array $a, array $b): int => $a['xp'] <=> $b['xp']);
        $result = [];
        $lvl = 1;
        foreach ($items as $item) {
            $result[] = [
                'level' => $lvl++,
                'xp'    => $item['xp'],
                'title' => $item['title'],
            ];
        }
        return $result;
    }

    /**
     * Compute non-depleting total XP earned by a user from positive ledger deltas.
     *
     * @param int $userid User ID.
     * @return float
     */
    public static function get_user_xp(int $userid): float {
        global $DB;

        if ($userid <= 0) {
            return 0.0;
        }
        $sql = "SELECT COALESCE(SUM(delta), 0)
                  FROM {enrol_trophy_ledger}
                 WHERE userid = :userid
                   AND delta > 0";
        return round((float)$DB->get_field_sql($sql, ['userid' => $userid]), 2);
    }

    /**
     * Compute level metadata for a given XP value using pre-parsed thresholds (pure in-memory).
     *
     * @param float $xp Total positive XP.
     * @param array[] $thresholds Output of parse_level_thresholds().
     * @return stdClass
     */
    public static function compute_level_for_xp(float $xp, array $thresholds): stdClass {
        $current = $thresholds[0];
        $next = null;
        $count = count($thresholds);

        for ($i = 0; $i < $count; $i++) {
            if ($xp >= $thresholds[$i]['xp']) {
                $current = $thresholds[$i];
                $next = $thresholds[$i + 1] ?? null;
            } else {
                break;
            }
        }

        $ismax = ($next === null);
        $currentxp = (float)$current['xp'];
        $nextxp = $ismax ? $currentxp : (float)$next['xp'];
        $progress = 100;
        $xpneeded = 0.0;

        if (!$ismax && $nextxp > $currentxp) {
            $span = $nextxp - $currentxp;
            $gained = max(0.0, $xp - $currentxp);
            $progress = (int)min(100, max(0, round(($gained / $span) * 100)));
            $xpneeded = round(max(0.0, $nextxp - $xp), 2);
        }

        return (object)[
            'level'           => (int)$current['level'],
            'title'           => $current['title'],
            'xp'              => round($xp, 2),
            'currentlevelxp'  => $currentxp,
            'nextlevelxp'     => $nextxp,
            'progresspercent' => $progress,
            'xpneeded'        => $xpneeded,
            'ismaxlevel'      => $ismax,
        ];
    }

    /**
     * Get cached level and XP progress for a user.
     *
     * @param int $userid User ID.
     * @return stdClass
     */
    public static function get_user_level(int $userid): stdClass {
        $cache = cache::make('enrol_trophy', 'rank_cache');
        $key = 'lvl_' . $userid;
        $cached = $cache->get($key);
        if ($cached instanceof stdClass) {
            return $cached;
        }

        $xp = self::get_user_xp($userid);
        $thresholds = self::parse_level_thresholds();
        $info = self::compute_level_for_xp($xp, $thresholds);
        $cache->set($key, $info);
        return $info;
    }

    /**
     * Invalidate cached level info for a user after a ledger mutation.
     *
     * @param int $userid User ID.
     * @return void
     */
    public static function invalidate_user_cache(int $userid): void {
        if ($userid <= 0) {
            return;
        }
        try {
            $cache = cache::make('enrol_trophy', 'rank_cache');
            $cache->delete('lvl_' . $userid);
        } catch (\Throwable $ignored) {
            // Cache store may not be initialized in early install/upgrade steps.
        }
    }

    /**
     * Get Course-level leaderboard (enrolled active users ranked by positive XP earned in this course).
     *
     * @param int $courseid Course ID.
     * @param int $cohortid Unused in Free (kept for block_trophy signature compatibility).
     * @param int $limit Max rows.
     * @param int $since Unused in Free (kept for signature compatibility).
     * @return stdClass[]
     */
    public static function get_course_leaderboard(
        int $courseid,
        int $cohortid = 0,
        int $limit = 50,
        int $since = 0
    ): array {
        global $DB;

        if ($courseid <= 0) {
            return [];
        }

        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false);
        $params = [
            'courseid'    => $courseid,
            'refcourseid' => $courseid,
            'actcourse'   => ledger_manager::ACTION_COURSE_REWARD,
            'actactivity' => ledger_manager::ACTION_ACTIVITY_REWARD,
        ];

        $sql = "SELECT u.id, {$namefields->selects}, COALESCE(SUM(l.delta), 0) AS totalxp
                  FROM {enrol_trophy_ledger} l
                  JOIN {user} u ON u.id = l.userid
                  JOIN {user_enrolments} ue ON ue.userid = u.id AND ue.status = 0
                  JOIN {enrol} e ON e.id = ue.enrolid AND e.courseid = :courseid AND e.status = 0
                 WHERE u.deleted = 0
                   AND u.suspended = 0
                   AND l.delta > 0
                   AND l.referenceid = :refcourseid
                   AND l.action IN (:actcourse, :actactivity)
              GROUP BY u.id, {$namefields->selects}
              ORDER BY totalxp DESC, u.id ASC";

        $records = $DB->get_records_sql($sql, $params, 0, max(1, $limit));
        return self::hydrate_leaderboard_rows($records);
    }

    /**
     * Find a user's standing in an already-fetched leaderboard array.
     *
     * @param stdClass[] $rows Hydrated leaderboard rows.
     * @param int $userid User ID.
     * @return stdClass|null
     */
    public static function get_user_rank_in_rows(array $rows, int $userid): ?stdClass {
        foreach ($rows as $row) {
            if ((int)$row->userid === $userid) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Hydrate leaderboard SQL rows with rank numbers and in-memory level info (zero DB queries).
     *
     * @param stdClass[] $records Raw DB records.
     * @return stdClass[]
     */
    private static function hydrate_leaderboard_rows(array $records): array {
        $thresholds = self::parse_level_thresholds();
        $rows = [];
        $rank = 1;
        foreach ($records as $rec) {
            $xp = round((float)$rec->totalxp, 2);
            $lvl = self::compute_level_for_xp($xp, $thresholds);
            $rows[] = (object)[
                'rank'       => $rank++,
                'userid'     => (int)$rec->id,
                'fullname'   => fullname($rec),
                'xp'         => $xp,
                'level'      => $lvl->level,
                'leveltitle' => $lvl->title,
                'profileurl' => (new \moodle_url('/user/profile.php', ['id' => (int)$rec->id]))->out(false),
            ];
        }
        return $rows;
    }
}
