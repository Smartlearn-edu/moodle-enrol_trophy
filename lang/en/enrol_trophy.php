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

/**
 * Language strings for enrol_trophy (EN).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activity_reward_amount'] = 'Points / reward for completing activity';
$string['activity_reward_amount_help'] = 'Leave blank to inherit the Course or Site default for this activity type. Enter 0 to explicitly disable rewards for this activity, or enter a positive number to override.';
$string['activity_rewards_heading'] = 'Trophy Rewards';
$string['amount'] = 'Amount';
$string['availablepoints_category'] = 'Your available points in {$a->category}: <strong>{$a->points} Points</strong>';
$string['badge_hold'] = 'Prerequisite Only (No Deduction)';
$string['badge_hold_short'] = 'Hold Check';
$string['badge_spend'] = 'Spends Balance';
$string['cachedef_currency_meta'] = 'Trophy currency metadata and custom prize image URLs';
$string['canntenrolearly'] = 'You cannot enrol yet; enrolment starts on {$a}.';
$string['canntenrollate'] = 'You cannot enrol anymore, since enrolment ended on {$a}.';
$string['cantenrol'] = 'Enrolment is disabled or inactive';
$string['categorybalances'] = 'Category Balances';
$string['confirmenrolment'] = 'Confirm enrolment';
$string['confirmenrolmenthold'] = 'Enrol using {$a} as a held prerequisite? Your balance will NOT be deducted.';
$string['confirmenrolmentspend'] = 'Are you sure you want to spend {$a} to enrol in this course?';
$string['consumptionmode'] = 'Consumption behavior';
$string['consumptionmode_auto'] = 'Smart Auto (Spend consumables / Hold credentials)';
$string['consumptionmode_help'] = 'Auto (Smart Default): Spends Points on enrolment and holds Trophies as non-deductible prerequisites. Spend: Always deducts the required balance. Hold: Verifies the student holds at least the required balance without deducting anything.';
$string['consumptionmode_hold'] = 'Hold Prerequisite (Check balance without deducting)';
$string['consumptionmode_spend'] = 'Spend (Deduct from wallet balance)';
$string['consumptionnotice_hold'] = 'Prerequisite check only: your wallet balance will not be deducted.';
$string['consumptionnotice_spend'] = 'Enrolling will deduct the required balance from your wallet.';
$string['cost'] = 'Cost:';
$string['costmode'] = 'Requirement mode';
$string['costmode_help'] = 'Choose whether learners unlock this course using Points or Trophies from their Global Wallet.';
$string['costmode_medal'] = '🏆 Trophy / Medal only';
$string['costmode_points'] = '🪙 Points only';
$string['course_ranks'] = 'Course Ranks';
$string['credit_rewards_hdr'] = 'Course Completion Rewards (Points & Trophies)';
$string['creditfieldname'] = 'Trophy profile field name';
$string['creditfieldname_desc'] = 'Name of the user profile field storing point/trophy value (e.g., my_trophy)';
$string['creditmanagement'] = 'Trophy & Points Management';
$string['creditrequired'] = 'Points required';
$string['creditrequired_help'] = 'Number of points required for enrollment in this course.';
$string['creditsupdated'] = 'User balances have been updated successfully';
$string['creditsystem_settings'] = 'Trophy System Settings';
$string['currencytype'] = 'Currency';
$string['default_consumptionmode'] = 'Default consumption behavior';
$string['default_consumptionmode_desc'] = 'Choose whether course enrolments spend currencies from the wallet, treat them as a non-deductible prerequisite (Hold), or automatically choose per currency type.';
$string['defaultnotification'] = 'You do not have enough points/trophies to enroll in this course. Required: {$a->required}, Available: {$a->available}';
$string['defaultrole'] = 'Default role assignment';
$string['defaultrole_desc'] = 'Select role to assign to users during trophy enrollment';
$string['earnedon'] = 'Earned on';
$string['enable_how_to_earn'] = 'Show earning suggestions on locked courses';
$string['enable_how_to_earn_desc'] = 'Suggest visible, uncompleted courses where learners can earn the missing balance when viewing a locked enrolment gate.';
$string['enable_leaderboard'] = 'Enable leaderboards (opt-in)';
$string['enable_leaderboard_desc'] = 'When enabled, learners can view Course, Category, and Program ranks. Disabled by default for learner privacy.';
$string['engagement_heading'] = 'Levels, Leaderboards & Student Discovery';
$string['engagement_heading_desc'] = 'Configure non-depleting XP levels, privacy-safe opt-in leaderboards, and locked-gate earning suggestions.';
$string['enrolenddate'] = 'End date';
$string['enrolenddate_help'] = 'If enabled, users can enroll themselves until this date only.';
$string['enrolenddaterror'] = 'Enrolment end date cannot be earlier than start date';
$string['enrolledholdwithmedal'] = 'Successfully enrolled! Prerequisite verified: {$a->medal} in {$a->category} (balance not deducted).';
$string['enrolledholdwithpoints'] = 'Successfully enrolled! Prerequisite verified: {$a->points} points in {$a->category} (balance not deducted).';
$string['enrolledwithmedal'] = 'Successfully enrolled using {$a->medal} in {$a->category}.';
$string['enrolledwithpoints'] = 'Successfully enrolled using {$a->points} {$a->category} points.';
$string['enrolperiod'] = 'Enrolment duration';
$string['enrolperiod_desc'] = 'Default length of time that the enrolment is valid. If set to zero, the enrolment duration will be unlimited by default.';
$string['enrolperiod_help'] = 'Length of time that the enrolment is valid, starting with the moment the user enrolls themselves. If disabled, the enrolment duration will be unlimited.';
$string['enrolstartdate'] = 'Start date';
$string['enrolstartdate_help'] = 'If enabled, users can enroll themselves from this date onward only.';
$string['enrolwithmedal'] = 'Enrol with {$a}';
$string['enrolwithpoints'] = 'Enrol with {$a} points';
$string['event_balance_adjusted'] = 'Trophy wallet balance adjusted';
$string['event_course_unlocked'] = 'Course unlocked via Trophy Gate';
$string['event_reward_awarded'] = 'Trophy completion reward awarded';
$string['expiredaction'] = 'Enrolment expiry action';
$string['expiredaction_help'] = 'Select action to perform when user enrolment expires. Note that some user data and settings are purged from course during course unenrolment.';
$string['expirynotify'] = 'Notify user about enrolment expiry';
$string['expirynotify_help'] = 'This setting determines whether expiry notification messages are sent.';
$string['expirynotifyall'] = 'Enroller and enrolled user';
$string['expirynotifyenroller'] = 'Enroller only';
$string['givemedal'] = 'Award Trophy / Medal on completion';
$string['givemedal_help'] = 'If enabled, students will receive a Trophy, Medal, or Merit prize upon completing this course.';
$string['givepoints'] = 'Award points on completion';
$string['givepoints_help'] = 'If enabled, students will automatically receive points upon completing this course.';
$string['globalcategory'] = 'Universal / Global';
$string['howtoearn_heading'] = 'Complete one of these courses to earn more:';
$string['in_category'] = 'in {$a}';
$string['insufficientbalance'] = 'Insufficient balance';
$string['insufficientbalancedetail'] = 'You need {$a->required} to enrol in this course. You currently have {$a->available}.';
$string['insufficientmedal'] = 'You need {$a->name} in {$a->category}. Your available balance is {$a->available}.';
$string['insufficientpoints'] = 'You need {$a->required} {$a->category} points. Your available balance is {$a->available} points.';
$string['leaderboard_disabled_notice'] = 'Leaderboards are currently disabled by the site administrator.';
$string['ledger_action'] = 'Action';
$string['ledger_action_activity_reward'] = 'Activity Reward';
$string['ledger_action_admin_adjust'] = 'Admin Adjustment';
$string['ledger_action_course_reward'] = 'Course Reward';
$string['ledger_action_enrol_hold_unlock'] = 'Course Unlock (Hold Prerequisite)';
$string['ledger_action_enrol_spend'] = 'Course Enrolment (Spend)';
$string['ledger_action_retro_sync'] = 'Retroactive Completion Sync';
$string['ledger_balanceafter'] = 'Balance After';
$string['ledger_currency'] = 'Currency';
$string['ledger_date'] = 'Date';
$string['ledger_delta'] = 'Change';
$string['ledger_empty'] = 'No ledger transactions found.';
$string['ledger_reason'] = 'Notes';
$string['ledger_reason_placeholder'] = 'Optional audit justification';
$string['ledger_tab'] = 'Transaction Ledger';
$string['level_badge'] = 'Level {$a}';
$string['level_label'] = 'Level';
$string['longtimenosee'] = 'Unenrol inactive after';
$string['longtimenosee_help'] = 'If users haven\'t accessed a course for a long time, then they are automatically unenrolled. This parameter specifies that time limit.';
$string['maxenrolled'] = 'Max enrolled users';
$string['maxenrolled_help'] = 'Specifies the maximum number of users that can enrol using trophies. 0 means no limit.';
$string['maxenrolledreached'] = 'Maximum number of users allowed to enrol was already reached.';
$string['medal_trophy'] = '🏆 Trophy';
$string['medalrequired'] = 'Trophies / Medals required';
$string['medalrequired_help'] = 'Number of trophies/medals required for enrollment in this course.';
$string['medalreward'] = 'Quantity awarded';
$string['medalreward_help'] = 'Number of trophies or medals awarded (typically 1 to 10).';
$string['messageprovider:course_completion_reward'] = 'Course completion trophy reward notifications';
$string['more_needed'] = '{$a} more needed';
$string['mywallet'] = 'My Rewards & Trophies';
$string['newenrols'] = 'Allow new enrolments';
$string['newenrols_desc'] = 'Allow users to enrol into new courses using trophies by default.';
$string['newenrols_help'] = 'This setting determines whether a user can enrol into this course.';
$string['no_almost_courses'] = 'No courses are currently at 50%+ progress toward unlocking.';
$string['no_ranks_yet'] = 'No qualifying XP entries found for this scope yet.';
$string['no_ready_courses'] = 'No additional courses are currently ready to unlock with your available balance.';
$string['nocreditinstance'] = 'No active trophy enrolment method found in {$a}.';
$string['nopastcompletions'] = 'All past course completions are already synced.';
$string['norewardsyet'] = 'No rewards earned yet. Complete courses to earn points and trophies!';
$string['notificationtext'] = 'Notification text';
$string['notificationtext_desc'] = 'Text to display to users when they do not have enough points or trophies for enrollment';
$string['nousersmatching'] = 'No users found matching \'{$a}\'';
$string['operation'] = 'Operation:';
$string['password'] = 'Enrolment key';
$string['password_help'] = 'An enrolment key enables access to the course to be restricted to only those who know the key.

If the field is left blank, any user can enrol in the course.

If an enrolment key is specified, any user attempting to enrol in the course will need to supply the key. Note that a user only needs to supply the enrolment key ONCE, when they enrol in the course.';
$string['passwordinvalid'] = 'Incorrect enrolment key, please try again';
$string['passwordreq'] = 'Require enrolment key';
$string['passwordreq_help'] = 'If enabled, users must supply the enrolment key before they can enrol into the course.';
$string['pastcompletionssynced'] = 'We found {$a->rewardscount} uncredited past course completion(s) and awarded your rewards to your wallet!';
$string['pluginname'] = 'Trophy-based Enrolment';
$string['pluginname_desc'] = 'Allows learners to earn Points and Trophies across courses and activities in a unified Global Wallet and use them to enrol in gated courses.';
$string['pointreward'] = 'Points awarded';
$string['pointreward_help'] = 'Number of points awarded to the student upon completing this course.';
$string['points_label'] = 'Points';
$string['preview_and_enrol'] = 'Preview & Enrol';
$string['privacy:metadata:enrol_trophy_balances'] = 'Stores user point and trophy balances scoped by course categories.';
$string['privacy:metadata:enrol_trophy_balances:balance'] = 'The current point or trophy balance.';
$string['privacy:metadata:enrol_trophy_balances:categoryid'] = 'The ID of the course category (0 for global universal balance).';
$string['privacy:metadata:enrol_trophy_balances:currencytype'] = 'The currency type (points or medal preset).';
$string['privacy:metadata:enrol_trophy_balances:timemodified'] = 'The timestamp when the balance was last modified.';
$string['privacy:metadata:enrol_trophy_balances:userid'] = 'The ID of the user whose balance is stored.';
$string['privacy:metadata:enrol_trophy_ledger'] = 'Stores an immutable double-entry ledger of every wallet credit, debit, hold verification, refund, and admin adjustment.';
$string['privacy:metadata:enrol_trophy_ledger:action'] = 'The action type that generated the ledger transaction.';
$string['privacy:metadata:enrol_trophy_ledger:actorid'] = 'The ID of the user who initiated the action (or 0 for system).';
$string['privacy:metadata:enrol_trophy_ledger:balanceafter'] = 'The resulting bucket balance immediately after this transaction.';
$string['privacy:metadata:enrol_trophy_ledger:categoryid'] = 'The category ID of the wallet bucket affected (0 for Global).';
$string['privacy:metadata:enrol_trophy_ledger:component'] = 'The plugin component that recorded the ledger entry.';
$string['privacy:metadata:enrol_trophy_ledger:currencytype'] = 'The currency key affected by this transaction.';
$string['privacy:metadata:enrol_trophy_ledger:delta'] = 'The signed change applied to the wallet bucket balance.';
$string['privacy:metadata:enrol_trophy_ledger:reason'] = 'Optional audit notes or justification recorded with the transaction.';
$string['privacy:metadata:enrol_trophy_ledger:referenceid'] = 'The related course or enrolment instance ID.';
$string['privacy:metadata:enrol_trophy_ledger:timecreated'] = 'The timestamp when the ledger transaction was created.';
$string['privacy:metadata:enrol_trophy_ledger:userid'] = 'The ID of the user whose wallet balance was recorded.';
$string['privacy:metadata:enrol_trophy_rewards'] = 'Stores course completion reward logs to prevent duplicate grants and maintain earning history.';
$string['privacy:metadata:enrol_trophy_rewards:categoryid'] = 'The ID of the course category where the reward was deposited.';
$string['privacy:metadata:enrol_trophy_rewards:courseid'] = 'The ID of the completed course.';
$string['privacy:metadata:enrol_trophy_rewards:credits'] = 'The quantity of points or trophies awarded.';
$string['privacy:metadata:enrol_trophy_rewards:cyclekey'] = 'The recurrence cycle key under which the reward was granted.';
$string['privacy:metadata:enrol_trophy_rewards:medaltype'] = 'The specific trophy or medal preset awarded.';
$string['privacy:metadata:enrol_trophy_rewards:rewardtype'] = 'The reward currency type (points or medal).';
$string['privacy:metadata:enrol_trophy_rewards:ruleid'] = 'The ID of the granular earning rule that granted the reward (0 for baseline course reward).';
$string['privacy:metadata:enrol_trophy_rewards:timecreated'] = 'The timestamp when the reward was issued.';
$string['privacy:metadata:enrol_trophy_rewards:userid'] = 'The ID of the user who received the completion reward.';
$string['privacy:metadata:profilefield'] = 'The trophy enrolment plugin stores and modifies user points and trophies within custom user profile fields and category wallet tables.';
$string['pro_and_more'] = 'And more — with a 1-click drop-in upgrade that preserves every point, trophy, and rule automatically.';
$string['pro_cmp_activity_points_feat'] = 'Inline Activity Points (modedit.php)';
$string['pro_cmp_admin_ledger_feat'] = 'Site-Wide Filtered Admin Ledger';
$string['pro_cmp_backup_privacy_feat'] = 'Backup, Restore & GDPR Privacy API';
$string['pro_cmp_bridges_feat'] = 'Open Badges 3.0 & Competency Bridges';
$string['pro_cmp_col_feature'] = 'Feature';
$string['pro_cmp_col_free'] = 'Free';
$string['pro_cmp_col_pro'] = '⭐ Pro';
$string['pro_cmp_commerce_feat'] = 'Credit Packs & Split-Pay (core_payment)';
$string['pro_cmp_course_rewards_feat'] = 'Course Completion Rewards';
$string['pro_cmp_credithours_feat'] = 'Academic Credit Hours';
$string['pro_cmp_credithours_pro'] = '✓ Decimal Tracking (e.g. 1.5, 3.0)';
$string['pro_cmp_currencies_feat'] = 'Currencies';
$string['pro_cmp_currencies_free'] = '2 (Points & Trophy)';
$string['pro_cmp_currencies_pro'] = 'Unlimited + 7 Presets & Custom Icons';
$string['pro_cmp_gates_feat'] = 'Enrolment Gates';
$string['pro_cmp_gates_free'] = 'Points or Trophy';
$string['pro_cmp_gates_pro'] = 'Points, Trophy, Credit Hours, Either & Both';
$string['pro_cmp_leaderboards_feat'] = 'Leaderboards';
$string['pro_cmp_leaderboards_free'] = 'Course Only';
$string['pro_cmp_leaderboards_pro'] = 'Course, Category, Program & Cohort + Resets';
$string['pro_cmp_levels_feat'] = 'Level Tiers & XP Bar';
$string['pro_cmp_levels_free'] = 'Fixed (7 Tiers)';
$string['pro_cmp_levels_pro'] = 'Custom Thresholds & Titles';
$string['pro_cmp_mobile_feat'] = 'Moodle Mobile App Support';
$string['pro_cmp_mobile_pro'] = '✓ Enabled (Full Pro)';
$string['pro_cmp_modes_feat'] = 'Consumption Modes (Spend / Hold / Auto)';
$string['pro_cmp_no'] = '—';
$string['pro_cmp_pathways_feat'] = 'Visual Pathway Trees';
$string['pro_cmp_refunds_feat'] = 'Drop-Window Auto-Refunds';
$string['pro_cmp_refunds_pro'] = '✓ Configurable % & Grace Window';
$string['pro_cmp_retrosync_feat'] = 'Retroactive Completion Sync';
$string['pro_cmp_retrosync_free'] = 'Manual (Course / User)';
$string['pro_cmp_retrosync_pro'] = 'Manual + Nightly Auto-Sync';
$string['pro_cmp_rule_builder_feat'] = '5-Trigger Rule Builder & Cooldowns';
$string['pro_cmp_rule_builder_pro'] = '✓ Unlimited Rules';
$string['pro_cmp_site_defaults_feat'] = 'Site Defaults & Bulk Activity Matrix';
$string['pro_cmp_student_wallet_feat'] = 'Student Wallet, Discovery & Personal Ledger';
$string['pro_cmp_transcript_feat'] = 'QR Official PDF Transcripts';
$string['pro_cmp_unlimited'] = '✓ Unlimited';
$string['pro_cmp_verify_feat'] = 'HMAC Verification Portal & LinkedIn';
$string['pro_cmp_wallet_scope_feat'] = 'Wallet Scoping';
$string['pro_cmp_wallet_scope_free'] = 'Global Only';
$string['pro_cmp_wallet_scope_pro'] = 'Global + Category + Inheritance';
$string['pro_cmp_yes'] = '✓ Enabled';
$string['pro_creator_credit'] = 'Built by SmartLearn Education';
$string['pro_cta_button'] = 'Explore Trophy Pro';
$string['pro_hero_subtitle'] = 'Unlock multi-category learning economies, verifiable academic credentials, automated rule builders, and built-in commerce.';
$string['pro_hero_title'] = 'Do more with Trophy Enrolment Pro';
$string['pro_menu_item'] = '⭐ Trophy Pro';
$string['pro_page_title'] = 'Trophy Enrolment Pro';
$string['pro_sec_automation_eyebrow'] = 'AUTOMATION & ENGAGEMENT';
$string['pro_sec_automation_title'] = 'Scale motivation across your entire site';
$string['pro_sec_credentials_eyebrow'] = 'CREDENTIALS & COMMERCE';
$string['pro_sec_credentials_title'] = 'Verifiable recognition & hybrid payments';
$string['pro_sec_economy_eyebrow'] = 'ECONOMY & SCOPING';
$string['pro_sec_economy_title'] = 'Flexible multi-currency learning economies';
$string['requirepassword'] = 'Require enrolment key';
$string['requirepassword_desc'] = 'Require enrolment key in new courses and prevent removal of enrolment key from existing courses.';
$string['reward'] = 'Reward';
$string['rewarddigestnotification_body'] = 'Congratulations {$a->user}!

You have successfully completed the course \'{$a->course}\' and earned the following rewards:

{$a->breakdown}';
$string['rewarddigestnotification_small'] = 'Rewards earned in {$a->course}: {$a->summary}';
$string['rewarddigestnotification_subject'] = 'Course rewards earned for completing {$a->course}: {$a->summary}';
$string['rewardhistory'] = 'Reward & Completion History';
$string['rewardmedalnotification_body'] = 'Congratulations {$a->user}!

You have successfully completed the course \'{$a->course}\' and earned {$a->medal} in {$a->category}.

Your new balance in {$a->category} is: {$a->balance}.';
$string['rewardmedalnotification_small'] = 'You earned {$a->medal} in {$a->category} for completing {$a->course}!';
$string['rewardmedalnotification_subject'] = 'You earned {$a->medal} in {$a->category} for completing {$a->course}!';
$string['rewardnotification_body'] = 'Congratulations {$a->user}!

You have successfully completed the course \'{$a->course}\' and earned {$a->credits} {$a->category} points.

Your new points balance in {$a->category} is: {$a->balance} points.';
$string['rewardnotification_small'] = 'You earned {$a->credits} {$a->category} points for completing {$a->course}!';
$string['rewardnotification_subject'] = 'You earned {$a->credits} {$a->category} points for completing {$a->course}!';
$string['rule_requirepass'] = 'Require passing grade (when supported)';
$string['searchbyname'] = 'Search by name, username, email...';
$string['searchusers'] = 'Search users';
$string['sendcoursewelcomemessage'] = 'Send course welcome message';
$string['sendcoursewelcomemessage_help'] = 'When a user self-enrols in a course, they may be sent a welcome message email. If sent from the course contact (by default the teacher), and more than one user has this role, the email is sent from the first user to be assigned the role.';
$string['set'] = 'Set value';
$string['settings_general'] = 'General settings';
$string['status'] = 'Enable trophy enrolment method';
$string['status_desc'] = 'Allow users to enrol into courses using trophies by default.';
$string['status_help'] = 'This setting determines whether users can enroll themselves into courses through trophy/point payment.';
$string['subtract'] = 'Subtract';
$string['synccompletions_btn'] = 'Sync Past Completions Now';
$string['synccompletions_desc'] = 'Scan past course completions in this course and award uncredited Points and Trophies to students who completed it before rewards were configured.';
$string['synccompletions_hdr'] = 'Retroactive Course Completion Rewards Sync';
$string['synccompletions_result_free'] = 'Retroactive sync complete: {$a->userscount} student(s) rewarded ({$a->rewardscount} grant(s), {$a->totalpoints} points and {$a->totalmedals} trophies).';
$string['syncnow_btn'] = 'Sync Past Completions';
$string['tab_almost_there'] = 'Almost There';
$string['tab_ready_unlock'] = 'Ready to Unlock';
$string['task_sync_enrolments'] = 'Process trophy enrolment expirations and inactivity cleanups';
$string['totalpoints'] = 'Total Points';
$string['totaltrophies'] = 'Trophies & Prizes';
$string['trophy:config'] = 'Configure trophy enrol instances';
$string['trophy:enrolself'] = 'Enrol self in course using trophies';
$string['trophy:manage'] = 'Manage enrolled users';
$string['trophy:unenrol'] = 'Unenrol users from course';
$string['trophy:unenrolself'] = 'Unenrol self from course';
$string['trophy_plural'] = 'Trophies';
$string['trophy_singular'] = 'Trophy';
$string['unknowncategory'] = 'Unknown Category';
$string['viewwallet'] = 'View My Rewards & Wallet';
$string['walletsummary'] = 'Rewards & Trophy Showcase';
$string['xp_to_next_level'] = '{$a} XP to next level';
$string['yourbalance'] = 'Your Balance:';
