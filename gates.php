<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Prerequisite Gates management page.
 *
 * Central management of prerequisite-to-course mappings.
 * One prerequisite can gate many target courses (e.g., LLN → 50 units).
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

// Check site-level capability.
require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

// Page parameters.
$action = optional_param('action', '', PARAM_ALPHA);
$gateid = optional_param('gateid', 0, PARAM_INT);
$prerequisiteid = optional_param('prerequisiteid', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_INT);

// Set up the page.
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/enrol/prerequisite/gates.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('managegates', 'enrol_prerequisite'));
$PAGE->set_heading(get_string('managegates', 'enrol_prerequisite'));

admin_externalpage_setup('enrol_prerequisite_gates');

// Process actions.
if ($action === 'delete' && $gateid) {
    if ($confirm && confirm_sesskey()) {
        $DB->delete_records('enrol_prerequisite_gates', ['id' => $gateid]);
        \core\notification::success(get_string('gatedeleted', 'enrol_prerequisite'));
        redirect(new moodle_url('/enrol/prerequisite/gates.php'));
    }

    // Show confirmation.
    $gate = $DB->get_record('enrol_prerequisite_gates', ['id' => $gateid], '*', MUST_EXIST);
    $prereq = $DB->get_record('course', ['id' => $gate->prerequisiteid], 'fullname');
    $target = $DB->get_record('course', ['id' => $gate->targetcourseid], 'fullname');

    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmdelete', 'enrol_prerequisite', [
            'prerequisite' => format_string($prereq->fullname),
            'target' => format_string($target->fullname),
        ]),
        new moodle_url('/enrol/prerequisite/gates.php', [
            'action' => 'delete',
            'gateid' => $gateid,
            'confirm' => 1,
            'sesskey' => sesskey(),
        ]),
        new moodle_url('/enrol/prerequisite/gates.php')
    );
    echo $OUTPUT->footer();
    exit;
}

if ($action === 'add' && $prerequisiteid) {
    require_sesskey();

    $targetcourses = required_param_array('targetcourses', PARAM_INT);
    $gatedmethods = optional_param_array('gatedmethods', [], PARAM_ALPHANUMEXT);

    $gatedmethodsjson = empty($gatedmethods) ? null : json_encode($gatedmethods);
    $now = time();
    $added = 0;

    foreach ($targetcourses as $targetid) {
        if ($targetid == $prerequisiteid) {
            continue; // Skip self-reference.
        }

        // Check if mapping already exists.
        if (
            $DB->record_exists('enrol_prerequisite_gates', [
            'prerequisiteid' => $prerequisiteid,
            'targetcourseid' => $targetid,
            ])
        ) {
            continue;
        }

        $gate = new stdClass();
        $gate->prerequisiteid = $prerequisiteid;
        $gate->targetcourseid = $targetid;
        $gate->gatedmethods = $gatedmethodsjson;
        $gate->timecreated = $now;
        $gate->timemodified = $now;

        $DB->insert_record('enrol_prerequisite_gates', $gate);
        $added++;
    }

    if ($added > 0) {
        \core\notification::success(get_string('gatesadded', 'enrol_prerequisite', $added));
    }

    redirect(new moodle_url('/enrol/prerequisite/gates.php'));
}

if ($action === 'sync' && $gateid) {
    require_sesskey();

    $gate = $DB->get_record('enrol_prerequisite_gates', ['id' => $gateid], '*', MUST_EXIST);

    // Run sync for this gate.
    \enrol_prerequisite\observer::sync_course_enrolments($gate->targetcourseid);

    \core\notification::success(get_string('gatesynced', 'enrol_prerequisite'));
    redirect(new moodle_url('/enrol/prerequisite/gates.php'));
}

if ($action === 'setunlockmode') {
    require_sesskey();

    $targetcourseid = required_param('targetcourseid', PARAM_INT);
    $unlockmode = required_param('unlockmode', PARAM_ALPHA);

    if (!in_array($unlockmode, ['all', 'any'])) {
        $unlockmode = 'all';
    }

    $now = time();
    $existing = $DB->get_record('enrol_prerequisite_config', ['targetcourseid' => $targetcourseid]);
    if ($existing) {
        $existing->unlockmode = $unlockmode;
        $existing->timemodified = $now;
        $DB->update_record('enrol_prerequisite_config', $existing);
    } else {
        $config = new stdClass();
        $config->targetcourseid = $targetcourseid;
        $config->unlockmode = $unlockmode;
        $config->timecreated = $now;
        $config->timemodified = $now;
        $DB->insert_record('enrol_prerequisite_config', $config);
    }

    \core\notification::success(get_string('unlockmodeupdated', 'enrol_prerequisite'));
    redirect(new moodle_url('/enrol/prerequisite/gates.php'));
}

if ($action === 'syncall') {
    require_sesskey();

    // Get all unique target courses.
    $targets = $DB->get_records_sql("SELECT DISTINCT targetcourseid FROM {enrol_prerequisite_gates}");

    foreach ($targets as $target) {
        \enrol_prerequisite\observer::sync_course_enrolments($target->targetcourseid);
    }

    \core\notification::success(get_string('allgatessynced', 'enrol_prerequisite'));
    redirect(new moodle_url('/enrol/prerequisite/gates.php'));
}

// Output page.
echo $OUTPUT->header();

// Add gate form.
echo $OUTPUT->heading(get_string('addgate', 'enrol_prerequisite'), 3);

echo '<form method="post" action="" class="mform">';
echo '<input type="hidden" name="action" value="add">';
echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';

// Get all categories for the filter.
$categories = $DB->get_records_sql(
    "SELECT DISTINCT cat.id, cat.name, cat.sortorder
       FROM {course_categories} cat
       JOIN {course} c ON c.category = cat.id
      WHERE c.id != :siteid AND c.visible = 1
   ORDER BY cat.sortorder",
    ['siteid' => SITEID]
);

// Prerequisite course selector with category data.
$courses = [];
$coursesbycategory = [];
$allcourses = $DB->get_records_sql(
    "SELECT c.id, c.fullname, c.shortname, c.enablecompletion, c.category, cat.name as categoryname
       FROM {course} c
       JOIN {course_categories} cat ON cat.id = c.category
      WHERE c.id != :siteid AND c.visible = 1
   ORDER BY cat.sortorder, c.sortorder",
    ['siteid' => SITEID]
);

foreach ($allcourses as $course) {
    $label = format_string($course->categoryname) . ' / ' . format_string($course->fullname);
    if (!$course->enablecompletion) {
        $label .= ' [!] ' . get_string('nocompletion', 'enrol_prerequisite');
    }
    $courses[$course->id] = [
        'label' => $label,
        'categoryid' => $course->category,
    ];
}

// Category filter dropdown.
echo '<div class="form-group row fitem mb-3">';
echo '<label class="col-md-3 col-form-label">' . get_string('filterbycategory', 'enrol_prerequisite') . '</label>';
echo '<div class="col-md-9">';
echo '<select id="category-filter" class="form-control custom-select">';
echo '<option value="">' . get_string('allcategories', 'enrol_prerequisite') . '</option>';
foreach ($categories as $cat) {
    echo '<option value="' . $cat->id . '">' . s(format_string($cat->name)) . '</option>';
}
echo '</select>';
echo '<small class="form-text text-muted">' . get_string('filterbycategoryhelp', 'enrol_prerequisite') . '</small>';
echo '</div>';
echo '</div>';

echo '<div class="form-group row fitem mb-3">';
echo '<label class="col-md-3 col-form-label">' . get_string('prerequisitecourse', 'enrol_prerequisite') . '</label>';
echo '<div class="col-md-9">';
echo '<select name="prerequisiteid" id="prerequisite-select" class="form-control custom-select" required>';
echo '<option value="">' . get_string('selectcourse', 'enrol_prerequisite') . '</option>';
foreach ($courses as $id => $coursedata) {
    echo '<option value="' . $id . '" data-category="' . $coursedata['categoryid'] . '">' . s($coursedata['label']) . '</option>';
}
echo '</select>';
echo '<small class="form-text text-muted">' . get_string('prerequisitehelp', 'enrol_prerequisite') . '</small>';
echo '</div>';
echo '</div>';

// Target courses multi-select.
echo '<div class="form-group row fitem mb-3">';
echo '<label class="col-md-3 col-form-label">' . get_string('targetcourses', 'enrol_prerequisite') . '</label>';
echo '<div class="col-md-9">';
echo '<select name="targetcourses[]" id="target-select" class="form-control" multiple size="20" required'
    . ' style="min-width:700px;width:100%;max-width:100%;font-size:0.95em;">';
foreach ($courses as $id => $coursedata) {
    echo '<option value="' . $id . '" data-category="' . $coursedata['categoryid'] . '">' . s($coursedata['label']) . '</option>';
}
echo '</select>';
echo '<small class="form-text text-muted">' . get_string('targetcourseshelp', 'enrol_prerequisite') . '</small>';
echo '</div>';
echo '</div>';

// Gated enrolment methods - only include enabled plugins.
$enrolmethods = [];
$enabledplugins = enrol_get_plugins(true);
$methodnames = ['cohort', 'manual', 'self', 'meta'];
foreach ($methodnames as $method) {
    if (isset($enabledplugins[$method])) {
        $enrolmethods[$method] = get_string('pluginname', 'enrol_' . $method);
    }
}

echo '<div class="form-group row fitem mb-3">';
echo '<label class="col-md-3 col-form-label">' . get_string('gatedmethods', 'enrol_prerequisite') . '</label>';
echo '<div class="col-md-9">';
foreach ($enrolmethods as $method => $label) {
    echo '<div class="form-check">';
    echo '<input type="checkbox" class="form-check-input" name="gatedmethods[]" value="' . $method . '"'
        . ' id="method_' . $method . '" checked>';
    echo '<label class="form-check-label" for="method_' . $method . '">' . $label . '</label>';
    echo '</div>';
}
echo '<small class="form-text text-muted">' . get_string('gatedmethodshelp', 'enrol_prerequisite') . '</small>';
echo '</div>';
echo '</div>';

echo '<div class="form-group row fitem mb-3">';
echo '<div class="col-md-9 offset-md-3">';
echo '<button type="submit" class="btn btn-primary">' . get_string('addgate', 'enrol_prerequisite') . '</button>';
echo '</div>';
echo '</div>';

echo '</form>';

echo '<hr>';

// Existing gates table.
echo $OUTPUT->heading(get_string('existinggates', 'enrol_prerequisite'), 3);

// Sync all button.
$syncurl = new moodle_url('/enrol/prerequisite/gates.php', ['action' => 'syncall', 'sesskey' => sesskey()]);
echo '<p><a href="' . $syncurl->out() . '" class="btn btn-secondary">';
echo get_string('syncall', 'enrol_prerequisite');
echo '</a></p>';

$gates = $DB->get_records_sql(
    "SELECT g.*,
            p.fullname as prerequisitename, p.shortname as prerequisiteshortname,
            t.fullname as targetname, t.shortname as targetshortname
       FROM {enrol_prerequisite_gates} g
       JOIN {course} p ON p.id = g.prerequisiteid
       JOIN {course} t ON t.id = g.targetcourseid
   ORDER BY p.fullname, t.fullname"
);

if (empty($gates)) {
    echo '<p class="text-muted">' . get_string('nogates', 'enrol_prerequisite') . '</p>';
} else {
    // Load unlock mode config for all target courses.
    $configs = $DB->get_records('enrol_prerequisite_config', [], '', 'targetcourseid, unlockmode');

    $table = new html_table();
    $table->head = [
        get_string('prerequisitecourse', 'enrol_prerequisite'),
        get_string('targetcourse', 'enrol_prerequisite'),
        get_string('unlockmode', 'enrol_prerequisite'),
        get_string('gatedmethods', 'enrol_prerequisite'),
        get_string('datecreated', 'enrol_prerequisite'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'table table-striped';

    $renderedunlockmode = [];

    foreach ($gates as $gate) {
        $methods = $gate->gatedmethods ? json_decode($gate->gatedmethods, true) : [];
        $methodsstr = empty($methods) ? get_string('allmethods', 'enrol_prerequisite') : implode(', ', $methods);

        $datecreated = !empty(
            $gate->timecreated
        ) ? userdate(
            $gate->timecreated,
            get_string('strftimedatefullshort', 'langconfig')
        ) : '-';

        $actions = [];
        $actions[] = html_writer::link(
            new moodle_url('/enrol/prerequisite/gates.php', ['action' => 'sync', 'gateid' => $gate->id, 'sesskey' => sesskey()]),
            $OUTPUT->pix_icon('t/reload', get_string('sync', 'enrol_prerequisite')),
            ['title' => get_string('sync', 'enrol_prerequisite')]
        );
        $actions[] = html_writer::link(
            new moodle_url('/enrol/prerequisite/gates.php', ['action' => 'delete', 'gateid' => $gate->id]),
            $OUTPUT->pix_icon('t/delete', get_string('delete')),
            ['title' => get_string('delete')]
        );

        // Unlock mode toggle — show once per target course, blank for subsequent rows.
        $unlockmodecell = '';
        if (!isset($renderedunlockmode[$gate->targetcourseid])) {
            $currentmode = isset($configs[$gate->targetcourseid]) ? $configs[$gate->targetcourseid]->unlockmode : 'all';
            $othermode = ($currentmode === 'all') ? 'any' : 'all';
            $currentlabel = get_string('unlockmode_' . $currentmode, 'enrol_prerequisite');
            $otherlabel = get_string('unlockmode_' . $othermode, 'enrol_prerequisite');

            $toggleurl = new moodle_url('/enrol/prerequisite/gates.php', [
                'action' => 'setunlockmode',
                'targetcourseid' => $gate->targetcourseid,
                'unlockmode' => $othermode,
                'sesskey' => sesskey(),
            ]);

            $unlockmodecell = '<strong>' . $currentlabel . '</strong> ';
            $unlockmodecell .= html_writer::link(
                $toggleurl,
                get_string('switchto', 'enrol_prerequisite', $otherlabel),
                ['class' => 'btn btn-outline-secondary btn-sm']
            );

            $renderedunlockmode[$gate->targetcourseid] = true;
        }

        $table->data[] = [
            html_writer::link(
                new moodle_url('/course/view.php', ['id' => $gate->prerequisiteid]),
                format_string($gate->prerequisitename)
            ),
            html_writer::link(
                new moodle_url('/course/view.php', ['id' => $gate->targetcourseid]),
                format_string($gate->targetname)
            ),
            $unlockmodecell,
            $methodsstr,
            $datecreated,
            implode(' ', $actions),
        ];
    }

    echo html_writer::table($table);
}

// Add JavaScript for category filtering.
$js = <<<JS
document.addEventListener('DOMContentLoaded', function () {
    var categoryFilter = document.getElementById('category-filter');
    var prerequisiteSelect = document.getElementById('prerequisite-select');
    var targetSelect = document.getElementById('target-select');

    if (!categoryFilter || !prerequisiteSelect || !targetSelect) {
        return;
    }

    // Store original options.
    var prereqOptions = Array.from(prerequisiteSelect.options);
    var targetOptions = Array.from(targetSelect.options);

    categoryFilter.addEventListener('change', function () {
        var selectedCategory = this.value;

        // Filter prerequisite select.
        while (prerequisiteSelect.options.length > 0) {
            prerequisiteSelect.remove(0);
        }
        prereqOptions.forEach(function (opt) {
            if (!selectedCategory || opt.value === '' || opt.getAttribute('data-category') === selectedCategory) {
                prerequisiteSelect.add(opt.cloneNode(true));
            }
        });

        // Filter target select (preserve selections if they match filter).
        var selectedValues = Array.from(targetSelect.selectedOptions).map(function (opt) {
            return opt.value;
        });
        while (targetSelect.options.length > 0) {
            targetSelect.remove(0);
        }
        targetOptions.forEach(function (opt) {
            if (!selectedCategory || opt.getAttribute('data-category') === selectedCategory) {
                var newOpt = opt.cloneNode(true);
                if (selectedValues.indexOf(opt.value) !== -1) {
                    newOpt.selected = true;
                }
                targetSelect.add(newOpt);
            }
        });
    });
});
JS;

echo '<script>' . $js . '</script>';

echo $OUTPUT->footer();
