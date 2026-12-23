# Changelog

All notable changes to **Trophy & Points-based Enrolment (`enrol_trophy`) — Community Free Edition** are documented in this file.

## [3.1.0-free] - 2026-12-23 (`2026122301`)

### Added
- **Clean Community Free Architecture**: Rebuilt from the Pro `3.1.0` core to share identical database schemas, event payloads, canonical constants, and Global Wallet storage (`categoryid = 0`) for a seamless zero-data-loss 1-click upgrade to Trophy Pro.
- **Global Wallet (Points + Trophy)**: Unified site-wide Points (`points`, default `spend`) and Trophy (`trophy`, default `hold`) balances, backed by `enrol_trophy_balances` and the immutable double-entry `enrol_trophy_ledger`.
- **Uncapped Inline Activity Points (`modedit.php`)**: Added native `Activity Completion Points Reward` controls inside course module settings (with optional passing-grade requirement) stored cleanly in `enrol_trophy_rules`.
- **Dual-Mechanic Enrolment Gating**: Supports `points_only` and `medal_only` (Trophy) gates with `spend`, `hold`, and `auto` consumption mechanics, plus full standard Moodle enrolment controls and lifecycle task (`sync_enrolments`).
- **Learner Wallet, Levels & Course Discovery (`wallet.php`)**: Added 7-tier Level/XP progress bar, Reward History, Ready to Unlock, Almost There, How to Earn More suggestions on locked gates, and paginated personal Transaction Ledger.
- **Opt-In Course Leaderboard (`ranks.php`)**: Added course-level student XP leaderboard (disabled by default).
- **Moodle Mobile App & Web Services Parity**: Added full Moodle Mobile App Site Plugin (`db/mobile.php`, `classes/output/mobile.php`, `templates/mobileapp/*`) and 5 external web services (`enrol_trophy_get_wallet`, `enrol_trophy_get_unlockable_courses`, `enrol_trophy_get_ranks`, `enrol_trophy_get_enrol_options`, `enrol_trophy_enrol_self`).
- **Backup & Restore (`backup/moodle2/`)**: Full roundtrip backup and restore for `enrol_trophy` instances, `enrol_trophy_courses`, and `enrol_trophy_rules` (with automatic post-restore `cmid` remapping).
- **Privacy API, Core Events & Localization**: Added GDPR export/deletion provider, core Moodle events, `course_rewards::get_completion_rewards()` read API, and complete English (`en`), Arabic (`ar`), and Spanish (`es`) language packs.
- **Admin-Only Showcase Page (`pro.php`)**: Added a clean `⭐ Trophy Pro` navigation item inside the admin settings tree with zero student/teacher ads or inline upsells.
