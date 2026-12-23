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
 * Renderable for the admin-only Trophy Pro showcase page.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pro_page implements renderable, templatable {
    /**
     * Export structured Pro showcase data for Mustache rendering.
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
                'items'   => [
                    [
                        'title' => get_string('pro_feat_catwallets_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_catwallets_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_currencies_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_currencies_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_vipgates_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_vipgates_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_refunds_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_refunds_desc', 'enrol_trophy'),
                    ],
                ],
            ],
            [
                'eyebrow' => get_string('pro_sec_credentials_eyebrow', 'enrol_trophy'),
                'title'   => get_string('pro_sec_credentials_title', 'enrol_trophy'),
                'items'   => [
                    [
                        'title' => get_string('pro_feat_credithours_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_credithours_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_verify_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_verify_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_transcript_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_transcript_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_commerce_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_commerce_desc', 'enrol_trophy'),
                    ],
                ],
            ],
            [
                'eyebrow' => get_string('pro_sec_automation_eyebrow', 'enrol_trophy'),
                'title'   => get_string('pro_sec_automation_title', 'enrol_trophy'),
                'items'   => [
                    [
                        'title' => get_string('pro_feat_rules_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_rules_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_defaults_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_defaults_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_bridges_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_bridges_desc', 'enrol_trophy'),
                    ],
                    [
                        'title' => get_string('pro_feat_analytics_title', 'enrol_trophy'),
                        'desc'  => get_string('pro_feat_analytics_desc', 'enrol_trophy'),
                    ],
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
