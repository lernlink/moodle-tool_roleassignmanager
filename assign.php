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
 * Admin tool "Assign roles relative to multiple users" - Assign page
 *
 * @package    tool_roleassignmanager
 * @copyright  2025 Lukas "MuLu" Müller, lern.link GmbH <mulu@lernlink.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/admin/roles/lib.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('toolroleassignmanager');
$context = context_system::instance();

// Define parameters. Optional, user can choose them.
$userid = optional_param('userid', 0, PARAM_INT);
$roleid = optional_param('roleid', 0, PARAM_INT);

// Get all roles that can be assign in the user-context.
$sql = 'SELECT r.id, r.shortname, r.name, r.description
    FROM {role} r
    JOIN {role_context_levels} rcl ON r.id = rcl.roleid
    WHERE rcl.contextlevel = :contextuser
    ORDER BY r.sortorder';

$params = ['contextuser' => CONTEXT_USER];
$assignableroles = $DB->get_records_sql($sql, $params);

// Default definitions.
$pageurl = new moodle_url('/admin/tool/roleassignmanager/assign.php');
$PAGE->set_context(context_system::instance());
$PAGE->activityheader->disable();
$PAGE->set_title(get_string('assignrolesrelativetomultipleusers', 'tool_roleassignmanager'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('assignrolesrelativetomultipleusers', 'tool_roleassignmanager'));

if (empty($userid)) {
    // User not defined, show selector.
    $userselector = new \core_role_check_users_selector('userid', []);

    // Show UI for choosing a manager user.
    echo $OUTPUT->box_start('generalbox boxwidthnormal boxaligncenter', 'chooseuser');
    echo '<form method="post" action="' . $pageurl . '" >';

    // User selector.
    echo $OUTPUT->heading('<label for="reportuser">' . get_string('selectauser', 'core_role') . '</label>', 3);
    $userselector->display();

    // Submit button and the end of the form.
    echo '<p id="chooseusersubmit"><input type="submit" value="' . get_string('selectauser', 'core_role') . '" ' .
         'class="btn btn-primary"/></p>';
    echo '</form>';
    echo $OUTPUT->box_end();
} else if (empty($roleid)) {
    // Role not defined, show table to select.
    $pageurl->param('userid', $userid);

    // Print instruction.
    echo $OUTPUT->heading(get_string('chooseroletoassign', 'core_role'), 3);

    // Print overview table.
    $table = new html_table();
    $table->id = 'assignrole';
    $table->head = [get_string('role'), get_string('description')];
    $table->colclasses = ['leftalign role', 'leftalign', 'centeralign userrole'];
    $table->attributes['class'] = 'admintable generaltable';

    foreach ($assignableroles as $role) {
        $description = format_string($role->description);
        $assignurl = new moodle_url($pageurl, ['roleid' => $role->id, 'userid' => $userid]);
        $row = ['<a href="' . $assignurl . '">' . $role->name . '</a>',
                $description];
        $table->data[] = $row;
    }

    echo html_writer::table($table);
} else {
    // Extend URL.
    $pageurl->param('userid', $userid);
    $pageurl->param('roleid', $roleid);

    // Create selector for assigned users.
    $currentuserselector = new \tool_roleassignmanager\manager_user_selector(
        'removeselect',
        ['roleid' => $roleid, 'userid' => $userid, 'limituser' => true]
    );

    // Create selector for unassigned users.
    $potentialuserselector = new \tool_roleassignmanager\manager_user_selector(
        'addselect',
        ['roleid' => $roleid, 'userid' => $userid, 'limituser' => false]
    );

    // Process incoming role assignments.
    if (optional_param('add', false, PARAM_BOOL) && confirm_sesskey()) {
        $userstoassign = $potentialuserselector->get_selected_users();
        if (!empty($userstoassign)) {
            foreach ($userstoassign as $adduser) {
                // Create/Get user context.
                $usercontext = context_user::instance($adduser->id);

                role_assign($roleid, $userid, $usercontext->id);
            }

            $potentialuserselector->invalidate_selected_users();
            $currentuserselector->invalidate_selected_users();
        }
    }

    // Process incoming role unassignments.
    if (optional_param('remove', false, PARAM_BOOL) && confirm_sesskey()) {
        $userstounassign = $currentuserselector->get_selected_users();
        if (!empty($userstounassign)) {
            foreach ($userstounassign as $removeuser) {
                // Create/Get user context.
                $usercontext = context_user::instance($removeuser->id);

                // Unassign only roles that are added manually, no messing with other components!!!
                role_unassign($roleid, $userid, $usercontext->id, '');
            }

            $potentialuserselector->invalidate_selected_users();
            $currentuserselector->invalidate_selected_users();
        }
    }

    // Print the form with the two user selectors.
    echo $OUTPUT->render_from_template('tool_roleassignmanager/assign_form', [
        'actionurl' => $pageurl->out(false),
        'existingselector' => $currentuserselector->display(true),
        'potentialselector' => $potentialuserselector->display(true),
        'larrow' => $OUTPUT->larrow(),
        'rarrow' => $OUTPUT->rarrow(),
    ]);
    $PAGE->requires->js_init_call('M.core_role.init_add_assign_page');

    // Print a form to swap roles.
    echo '<div class="backlink">';

    $roleswithnames = [];
    foreach ($assignableroles as $role) {
        $roleswithnames[$role->id] = $role->name;
    }

    $select = new single_select($pageurl, 'roleid', $roleswithnames, $roleid, null);
    $select->label = get_string('assignanotherrole', 'core_role');
    echo $OUTPUT->render($select);
    echo '</div>';
}
$PAGE->set_url($pageurl);

echo $OUTPUT->footer();
