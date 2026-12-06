# Course Prerequisite (enrol_prerequisite)

A gatekeeper enrolment plugin for Moodle. It suspends a learner's existing enrolment —
whether that came from cohort sync, manual enrolment or self-enrolment — until they have
completed one or more prerequisite courses. When the prerequisite is completed the
enrolment is reactivated immediately, without waiting for cron.

One prerequisite course can gate any number of target courses. A single Language, Literacy
and Numeracy assessment can gate fifty downstream unit courses, and completing it unlocks
all of them at once.

## Requirements

- Moodle 4.1 or later (tested to Moodle 5.x)
- Completion tracking enabled on each prerequisite course

## Installation

Copy the plugin to `enrol/prerequisite` and visit **Site administration → Notifications**,
or install the ZIP through **Site administration → Plugins → Install plugins**.

After installing, enable the plugin under **Site administration → Plugins → Enrolments →
Manage enrol plugins**.

## Configuring gates

Go to **Site administration → Plugins → Enrolments → Manage prerequisite gates**
(`/enrol/prerequisite/gates.php`).

For each gate you choose:

- **Prerequisite course** — the course that must be completed
- **Target courses** — the courses that stay locked until it is
- **Gated enrolment methods** — which enrolment methods the gate applies to. Leaving every
  box unticked gates *all* methods
- **Unlock mode** — whether every prerequisite is required (AND) or any one is enough (OR)

## What learners see

A learner held back by a gate who opens the course (or its enrolment page) sees
"This course opens for you as soon as you complete:" with a link to each prerequisite they
still need. Their place opens as soon as they complete it.

## Staff bypass

Prerequisite gates are meant for learners. Teaching and administrative staff are
permanently enrolled in courses they will never complete, so gating them would suspend
their enrolment on every sync and cut them off from the course, the gradebook and their own
students.

A user is never gated when **any** of the following is true:

1. They are a site administrator.
2. They hold `moodle/course:update` in the course — anyone who can edit a course is staff.
3. They hold `enrol/prerequisite:bypassgate`. This is granted by archetype to **manager**,
   **coursecreator**, **editingteacher** and **teacher**, so any custom role built on one of
   those archetypes inherits the bypass automatically. A role renamed from "Non-editing
   teacher" to "Assessor" keeps its bypass, because the bypass follows the archetype rather
   than the role's short name.
4. They hold a role ticked in **Roles that are never gated** in the plugin settings.

Point 4 exists for custom roles created from scratch with **no archetype**. Those inherit
nothing, so they must be ticked explicitly. The setting lists every role on the site,
including custom ones.

Note that point 2 alone is not sufficient. A non-editing teaching role — an Assessor, for
example — does not hold `moodle/course:update`, which is exactly why the capability in
point 3 exists and is granted to the `teacher` archetype as well.

### Bypass settings

| Setting | Default | Purpose |
| --- | --- | --- |
| Exempt staff from gating | On | Master switch. Turning it off gates everyone, including staff. |
| Roles that are never gated | manager, coursecreator, editingteacher, teacher | Tick any additional role, including custom ones with no archetype. |
| Reactivate wrongly gated staff | On | When a sync finds an exempt user whose enrolment is suspended, set it back to active. This repairs staff suspended by a gate before version 2.5.7. Turn it off if you suspend staff enrolments by hand for other reasons. |

Exemption is resolved once per course per request and cached, so it does not add a query per
user on large rosters. Ticked roles are read from role assignments rather than through an
enrolment-aware call, so a user whose enrolment is already suspended is still recognised as
staff — otherwise one wrong suspension would lock them out permanently.

## Capabilities

| Capability | Default roles |
| --- | --- |
| `enrol/prerequisite:config` | manager, editingteacher |
| `enrol/prerequisite:manage` | manager, editingteacher |
| `enrol/prerequisite:unenrol` | manager, editingteacher |
| `enrol/prerequisite:unenrolself` | student |
| `enrol/prerequisite:bypassgate` | manager, coursecreator, editingteacher, teacher |

## Scheduled task

`\enrol_prerequisite\task\sync_enrolments` runs every 15 minutes by default and reconciles
every gated course. It exists to catch cases where an event was missed — server restarts,
LTI imports, CLI-driven completions. Enrolment changes normally happen immediately via
event observers, so this task is a safety net rather than the primary mechanism.

## Testing

```
vendor/bin/phpunit --testsuite enrol_prerequisite_testsuite
```

## Licence

GPL v3 or later. See `LICENSE`.
