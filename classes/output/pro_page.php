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

namespace enrol_trophy\output;

use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * Renderable for the admin-only Trophy Pro Free vs Pro comparison page.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pro_page implements renderable, templatable {
    /**
     * Build a localized comparison row array.
     *
     * @param string $featurekey Language string key for the feature label.
     * @param string $freekey Language string key for the Free column value.
     * @param string $prokey Language string key for the Pro column value.
     * @param string $freestate 'yes', 'limit', or 'no'.
     * @param string $prostate 'yes' or 'pro'.
     * @return array
     */
    private static function row(
        string $featurekey,
        string $freekey,
        string $prokey,
        string $freestate = 'no',
        string $prostate = 'pro'
    ): array {
        return [
            'feature'   => get_string($featurekey, 'enrol_trophy'),
            'free'      => get_string($freekey, 'enrol_trophy'),
            'pro'       => get_string($prokey, 'enrol_trophy'),
            'freeclass' => 'enrol-trophy-cmp-' . $freestate,
            'proclass'  => 'enrol-trophy-cmp-' . $prostate,
        ];
    }

    /**
     * Export structured Free vs Pro comparison data for Mustache rendering.
     *
     * @param renderer_base $output Renderer.
     * @return stdClass
     */
    public function export_for_template(renderer_base $output): stdClass {
        $ctaurl = 'https://smartlearn.education/plugins/enrol-trophy-pro/?ref=plugin_promopage';

        $sections = [
            [
                'eyebrow' => get_string('pro_sec_economy_eyebrow', 'enrol_trophy'),
                'title'   => get_string('pro_sec_economy_title', 'enrol_trophy'),
                'rows'    => [
                    self::row(
                        'pro_cmp_wallet_scope_feat',
                        'pro_cmp_wallet_scope_free',
                        'pro_cmp_wallet_scope_pro',
                        'limit',
                        'pro'
                    ),
                    self::row(
                        'pro_cmp_currencies_feat',
                        'pro_cmp_currencies_free',
                        'pro_cmp_currencies_pro',
                        'limit',
                        'pro'
                    ),
                    self::row(
                        'pro_cmp_gates_feat',
                        'pro_cmp_gates_free',
                        'pro_cmp_gates_pro',
                        'limit',
                        'pro'
                    ),
                    self::row('pro_cmp_modes_feat', 'pro_cmp_yes', 'pro_cmp_yes', 'yes', 'yes'),
                    self::row('pro_cmp_refunds_feat', 'pro_cmp_no', 'pro_cmp_refunds_pro', 'no', 'pro'),
                    self::row('pro_cmp_credithours_feat', 'pro_cmp_no', 'pro_cmp_credithours_pro', 'no', 'pro'),
                ],
            ],
            [
                'eyebrow' => get_string('pro_sec_automation_eyebrow', 'enrol_trophy'),
                'title'   => get_string('pro_sec_automation_title', 'enrol_trophy'),
                'rows'    => [
                    self::row('pro_cmp_course_rewards_feat', 'pro_cmp_yes', 'pro_cmp_yes', 'yes', 'yes'),
                    self::row('pro_cmp_activity_points_feat', 'pro_cmp_unlimited', 'pro_cmp_unlimited', 'yes', 'yes'),
                    self::row('pro_cmp_rule_builder_feat', 'pro_cmp_no', 'pro_cmp_rule_builder_pro', 'no', 'pro'),
                    self::row('pro_cmp_site_defaults_feat', 'pro_cmp_no', 'pro_cmp_yes', 'no', 'pro'),
                    self::row('pro_cmp_pathways_feat', 'pro_cmp_no', 'pro_cmp_yes', 'no', 'pro'),
                    self::row(
                        'pro_cmp_leaderboards_feat',
                        'pro_cmp_leaderboards_free',
                        'pro_cmp_leaderboards_pro',
                        'limit',
                        'pro'
                    ),
                    self::row('pro_cmp_levels_feat', 'pro_cmp_levels_free', 'pro_cmp_levels_pro', 'limit', 'pro'),
                    self::row(
                        'pro_cmp_retrosync_feat',
                        'pro_cmp_retrosync_free',
                        'pro_cmp_retrosync_pro',
                        'limit',
                        'pro'
                    ),
                ],
            ],
            [
                'eyebrow' => get_string('pro_sec_credentials_eyebrow', 'enrol_trophy'),
                'title'   => get_string('pro_sec_credentials_title', 'enrol_trophy'),
                'rows'    => [
                    self::row('pro_cmp_student_wallet_feat', 'pro_cmp_yes', 'pro_cmp_yes', 'yes', 'yes'),
                    self::row('pro_cmp_mobile_feat', 'pro_cmp_yes', 'pro_cmp_mobile_pro', 'yes', 'pro'),
                    self::row('pro_cmp_backup_privacy_feat', 'pro_cmp_yes', 'pro_cmp_yes', 'yes', 'yes'),
                    self::row('pro_cmp_admin_ledger_feat', 'pro_cmp_no', 'pro_cmp_yes', 'no', 'pro'),
                    self::row('pro_cmp_verify_feat', 'pro_cmp_no', 'pro_cmp_yes', 'no', 'pro'),
                    self::row('pro_cmp_transcript_feat', 'pro_cmp_no', 'pro_cmp_yes', 'no', 'pro'),
                    self::row('pro_cmp_bridges_feat', 'pro_cmp_no', 'pro_cmp_yes', 'no', 'pro'),
                    self::row('pro_cmp_commerce_feat', 'pro_cmp_no', 'pro_cmp_yes', 'no', 'pro'),
                ],
            ],
        ];

        return (object)[
            'herotitle'    => get_string('pro_hero_title', 'enrol_trophy'),
            'herosubtitle' => get_string('pro_hero_subtitle', 'enrol_trophy'),
            'ctalabel'     => get_string('pro_cta_button', 'enrol_trophy'),
            'ctaurl'       => $ctaurl,
            'sections'     => $sections,
            'andmore'      => get_string('pro_and_more', 'enrol_trophy'),
            'credit'       => get_string('pro_creator_credit', 'enrol_trophy'),
        ];
    }
}
