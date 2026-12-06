# Changelog - Course Prerequisite Enrolment Plugin

All notable changes to this plugin will be documented in this file.

## [2.6.0] - 2026-12-06

### Added
- **Learners are told what to complete.** A learner held back by a gate used to see only Moodle's
  "You cannot enrol yourself in this course". The course and enrolment pages now show
  "This course opens for you as soon as you complete:" with a link to each prerequisite still
  to do (or "any one of" for OR gates).

### Fixed
- **Teachers enrolled into a gated course were suspended.** Moodle fires the enrolment event
  before it assigns the role, so the gate treated every new enrolment as a learner's. Teachers,
  non-editing teachers and other exempt staff enrolled manually (or by any method that assigns
  a role) were locked out until the next sync repaired it. The gate now undoes that suspension
  as soon as the role arrives.
- Removed a hook registration for a Moodle hook that does not exist
  (`core_course\hook\after_my_courses_loaded`) and a callback class that was never defined.
  Gating itself works through enrolment suspension and is unchanged.
- Moodle code checker clean-up; added Moodle plugin CI. Declared support for Moodle 4.1 to 5.3.

## [2.5.7] - 2026-08-17

### Fixed
- **Staff were permanently suspended by prerequisite gates.** The scheduled task and the
  `user_enrolment_created` observer suspended every gated user with no role or capability
  check. Because staff are permanently enrolled in courses they will never complete, every
  sync re-suspended them, and re-enrolling them was undone within one cron cycle. A teacher
  bypass existed only in `filter_my_courses()`, which hides courses from the My Courses list
  and does not affect enrolment status.
- The scheduled task could gate and suspend the plugin's own `prerequisite` enrolments when
  `gatedmethods` was empty. `user_enrolment_created()` had always skipped them; the two paths
  now behave the same.

### Added
- New capability `enrol/prerequisite:bypassgate`, allowed by archetype for manager,
  coursecreator, editingteacher and teacher. Custom roles built on those archetypes inherit
  the bypass automatically on upgrade, on any site, with no configuration.
- New setting **Roles that are never gated** (`bypassroles`), listing every role on the site
  including custom ones. Covers roles created with no archetype, which inherit nothing.
- New setting **Exempt staff from gating** (`bypassenabled`, default on) as a master switch.
- New setting **Reactivate wrongly gated staff** (`bypassreactivate`, default on), which
  restores staff enrolments suspended by a gate before this release.
- PHPUnit coverage for the exemption logic in `tests/observer_test.php`.

### Changed
- Exemption is resolved once per course per request and cached, so adding the check does not
  add a query per user on large rosters.
- Ticked roles are resolved from role assignments rather than through an enrolment-aware
  call, so a user whose enrolment is already suspended is still recognised as staff.
- Language strings wrapped to the Moodle 132-character line limit; `defined('MOODLE_INTERNAL')`
  guard added to the language file.
- Maturity raised to `MATURITY_STABLE`.

## [2.4.1] - 2025-12-22

### Changed
- Added official Moodle 5.x compatibility declaration (`$plugin->supported = [401, 500]`)
- Verified all hook callbacks are compatible with Moodle 5

## [2.4.0] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [2.0.0] - 2025-12-01

### Added
- Enhanced prerequisite checking
- Multiple condition types
- Grace period support

## [1.0.0] - 2025-06-01

### Added
- Initial release
- Course prerequisite enrolment method
- Moodle 4.0+ compatibility
