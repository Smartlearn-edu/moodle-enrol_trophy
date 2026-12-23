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

use core_course_category;
use html_writer;

/**
 * Currency, trophy icon, and global wallet display registry (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class currency_registry {
    /** @var string[] Built-in currency slugs supported in Free. */
    public const BUILTIN_SLUGS = [
        'points',
        'trophy',
    ];

    /**
     * Resolve a currency/medal type into a canonical Free currency key ('points' or 'trophy').
     *
     * @param string $medaltype Currency or medal preset key.
     * @param string|null $customname Unused in Free (kept for signature compatibility).
     * @return string Normalized currency key.
     */
    public static function resolve_key(string $medaltype, ?string $customname = ''): string {
        return ($medaltype === 'points') ? 'points' : 'trophy';
    }

    /**
     * Render an HTML emoji icon for Points or Trophy.
     *
     * @param string $type Currency key ('points' or 'trophy').
     * @param string $size CSS font-size string (e.g. '24px', '1.1em').
     * @param string $extraclass Extra CSS class.
     * @return string HTML string.
     */
    public static function render_icon(string $type, string $size = '24px', string $extraclass = ''): string {
        $emoji = ($type === 'points') ? '🪙' : '🏆';
        return html_writer::tag('span', $emoji, [
            'class' => 'enrol-trophy-emoji-icon ' . $extraclass,
            'style' => 'font-size: ' . $size . '; line-height: 1; vertical-align: middle;',
        ]);
    }

    /**
     * Get medal preset types supported in Free.
     *
     * @return array<string, string>
     */
    public static function get_medal_types(): array {
        return [
            'trophy' => get_string('medal_trophy', 'enrol_trophy'),
        ];
    }

    /**
     * Get currency unit label.
     *
     * @param string $type Currency type ('points' or 'trophy').
     * @param float $amount Amount (to determine singular vs plural).
     * @param string $customname Unused in Free.
     * @return string Unit label.
     */
    public static function get_label(
        string $type,
        float $amount = 1.0,
        string $customname = ''
    ): string {
        if ($type === 'points') {
            return get_string('points_label', 'enrol_trophy');
        }
        $labelkey = ((int)$amount === 1) ? 'trophy_singular' : 'trophy_plural';
        return get_string($labelkey, 'enrol_trophy');
    }

    /**
     * Get formatted currency display string with icon.
     *
     * @param string $type Currency type ('points' or 'trophy').
     * @param string $customname Unused in Free.
     * @param float $amount Amount/count.
     * @param bool $includeicon Whether to include the icon prefix.
     * @return string Formatted string (e.g. '100 🪙 Points', '1 🏆 Trophy').
     */
    public static function get_display_name(
        string $type,
        string $customname = '',
        float $amount = 1.0,
        bool $includeicon = true
    ): string {
        $key = self::resolve_key($type);
        $label = self::get_label($key, $amount);
        $icon = $includeicon ? self::render_icon($key, '1.1em') . ' ' : '';
        return (int)$amount . ' ' . $icon . $label;
    }

    /**
     * Format currency amount as integer string.
     *
     * @param string $type Currency type.
     * @param float $amount Amount.
     * @return string
     */
    public static function format_amount(string $type, float $amount): string {
        return (string)(int)$amount;
    }

    /**
     * Format credit amount removing trailing zeros.
     *
     * @param float $credits Credit amount.
     * @return string
     */
    public static function format_credits(float $credits): string {
        $formatted = number_format($credits, 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    }

    /**
     * Get category display name (0 = Global; positive IDs resolved via pre-fetched map for legacy ledger rows).
     *
     * @param int $categoryid Course category ID.
     * @param array|null $catmap Pre-fetched map from core_course_category::make_categories_list().
     * @return string
     */
    public static function get_category_name(int $categoryid, ?array $catmap = null): string {
        if ($categoryid <= 0) {
            return get_string('globalcategory', 'enrol_trophy');
        }
        if ($catmap !== null) {
            return $catmap[$categoryid] ?? get_string('unknowncategory', 'enrol_trophy');
        }
        $category = core_course_category::get($categoryid, IGNORE_MISSING);
        if ($category) {
            return $category->get_formatted_name();
        }
        return get_string('unknowncategory', 'enrol_trophy');
    }

    /**
     * Free edition uses a Global (site-wide) wallet.
     *
     * @return bool
     */
    public static function allow_all_categories(): bool {
        return true;
    }

    /**
     * Get the display scope name for enrolment gating UI (always Global in Free).
     *
     * @param int $categoryid Course category ID.
     * @return string
     */
    public static function get_scope_display_name(int $categoryid): string {
        return get_string('globalcategory', 'enrol_trophy');
    }

    /**
     * Unused in Free Global Wallet mode (kept for signature compatibility).
     *
     * @param int $userid User ID.
     * @param string $type Currency key.
     * @param float $localavailable Balance in scope.
     * @param string $customname Optional custom name.
     * @return string
     */
    public static function get_other_categories_hint(
        int $userid,
        string $type,
        float $localavailable,
        string $customname = ''
    ): string {
        return '';
    }
}
