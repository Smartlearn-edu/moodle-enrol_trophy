# Trophy & Points-based Enrolment Plugin for Moodle — Community Free Edition (`enrol_trophy`)

[![Moodle 4.5–5.2](https://img.shields.io/badge/Moodle-4.5%20%7C%205.0%20%7C%205.1%20%7C%205.2-orange.svg)](https://moodle.org)
[![Edition: Community Free](https://img.shields.io/badge/Edition-Community%20Free-2ea44f.svg)](https://smartlearn.education)
[![License: GPL-3.0-or-later](https://img.shields.io/badge/License-GPL%20v3%2B-blue.svg)](https://www.gnu.org/licenses/gpl-3.0.html)

**Trophy & Points-based Enrolment — Community Free Edition** (`enrol_trophy`) is a clean, reliable gamified course enrolment and reward plugin for Moodle LMS. Students earn **Points 🪙** and **Trophies 🏆** from completing activities and courses in a unified **Global Wallet**, level up on **Course Leaderboards**, and unlock courses using **Spend**, **Hold**, or **Auto** gating rules — on both Desktop and the official **Moodle Mobile App**.

---

## Key Features (Community Free Edition)

- **Global Wallet Economy**:
  - **Points (🪙)**: Continuous integer credits earned across activities and course completions (default: spent on enrolment).
  - **Trophy (🏆)**: Discrete milestone badges awarded upon course completion (default: held as permanent achievements).
- **Enrolment Gating (`points_only` & `medal_only`)**:
  - Gate self-enrolment behind a required Points or Trophy threshold.
  - **Dual-Mechanic Consumption (`spend`, `hold`, `auto`)**: Deduct balances (`spend`), check non-deductible prerequisites (`hold`), or apply **Auto-Smart** (`auto`: spend Points, hold Trophies).
  - Full standard Moodle enrolment controls: duration/expiry, start/end dates, max enrolled limit, optional enrolment key, welcome emails, and automated expiry/`longtimenosee` cleanup (`\enrol_trophy\task\sync_enrolments`).
- **Course Completion Rewards & Uncapped Inline Activity Points**:
  - Award Points and/or Trophies automatically when a learner completes a course.
  - Assign an **Activity Completion Points Reward** directly inside any activity or resource's settings (`modedit.php`, with an optional pass-grade requirement and zero arbitrary activity caps).
  - Manually trigger single-course or single-user retroactive completion syncs.
- **Student Wallet, Levels & Discovery (`/enrol/trophy/wallet.php`)**:
  - Level & non-depleting XP progress bar across 7 built-in achievement tiers.
  - Total Points & Total Trophies summary cards, Reward History, **Ready to Unlock** courses, **Almost There** courses, **How to Earn More** suggestions on locked enrolment gates, and a full paginated personal **Transaction Ledger** (`enrol_trophy_ledger`).
- **Course Leaderboard (`/enrol/trophy/ranks.php`)**:
  - Opt-in course-level leaderboard (disabled by default in Admin settings) highlighting enrolled learners by XP earned inside each course.
- **Moodle Mobile App Full Parity**:
  - Built-in Moodle Mobile App site plugin (`db/mobile.php`, `db/services.php`, `templates/mobileapp/*`) with learner Wallet, Course Discovery, 1-tap Self-Enrol, and Course Ranks.
- **Reliability & Compliance**:
  - Zero N+1 batch queries and MUC application caching (`db/caches.php`).
  - Full Course Backup & Restore (`backup/moodle2/`), including inline `enrol_trophy_rules` `cmid` remapping.
  - Complete Privacy API / GDPR export and deletion (`classes/privacy/provider.php`).
  - Core Moodle Events (`course_unlocked`, `reward_awarded`, `balance_adjusted`) and public `\enrol_trophy\local\course_rewards::get_completion_rewards()` read API.
  - Localized in English (`en`), Arabic (`ar`), and Spanish (`es`).

---

## Requirements & Compatibility

- **Moodle Version**: Moodle 4.5 (LTS), 5.0, 5.1, 5.2+
- **PHP**: PHP 8.1, 8.2, 8.3, 8.4
- **Databases**: MySQL, MariaDB, PostgreSQL

---

## Installation & Quick Start

1. Download the `enrol_trophy-3.1.0-free.zip` package (or clone into `enrol/trophy/`).
2. In Moodle, go to **Site Administration > Plugins > Install plugins** and upload the ZIP.
3. Visit **Site Administration > Notifications** to complete database installation.
4. Enable the plugin under **Site Administration > Plugins > Enrolments > Manage enrol plugins**.
5. Configure **Points on completion** or **Activity Points** inside your courses, and add the **Trophy enrolment** method to gated courses.

---

## Seamless 1-Click Upgrade to Trophy Pro

Ready for **Category-Scoped Wallets**, **7 Currency Presets + Custom Currencies & Icons**, **Academic Credit Hours**, **HMAC Verification & LinkedIn Add-to-Profile**, **QR Official PDF Transcripts**, **Credit Packs & Split-Pay (`core_payment`)**, **Drop-Window Auto-Refunds**, **Open Badges 3.0 & Competency Bridges**, **5-Trigger Rule Builder & Visual Pathways**, **Category/Program/Cohort Leaderboards**, and **Nightly Auto-Sync**?

Explore **Site Administration > Plugins > Enrolments > Trophy Enrolment > ⭐ Trophy Pro** (`pro.php`).

> **Zero-Data-Loss Drop-In Upgrade**: Installing Trophy Pro (`2026122390+`) directly over Community Free (`2026122301`) cleanly upgrades the schema in place while preserving **100%** of every learner's Points, Trophies, immutable Ledger history, course completion rewards, activity rules, and enrolment instances — with zero lost data or manual migration steps.

---

## Maintainers & Author

- **Author**: Mohammad Nabil
- **Organization**: [SmartLearn Education](https://smartlearn.education)
- **Contact**: `mohammad@smartlearn.education`
