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

// Get the parameters. Both of them are optional as the user chooses them step by step.
$userid = optional_param('userid', 0, PARAM_INT);
$roleid = optional_param('roleid', 0, PARAM_INT);

// Set up the page. This checks the login and the required capability as well.
admin_externalpage_setup('toolroleassignmanager');
$context = context_system::instance();
$pageurl = new moodle_url('/admin/tool/roleassignmanager/assign.php');

// Get all roles which can be assigned in the user context, sorted by their sortorder and including their localised names.
$assignableroles = array_intersect_key(
    role_fix_names(get_all_roles(), $context, ROLENAME_ORIGINAL),
    array_flip(get_roles_for_contextlevels(CONTEXT_USER))
);

// If a user was chosen, verify that it is a real and active user.
if (!empty($userid)) {
    $user = core_user::get_user($userid, '*', MUST_EXIST);
    core_user::require_active_user($user);
    $pageurl->param('userid', $user->id);
}

// If a role was chosen, verify that it is a role which can be assigned in the user context.
if (!empty($userid) && !empty($roleid)) {
    if (!array_key_exists($roleid, $assignableroles)) {
        throw new moodle_exception('invalidroleid', 'error');
    }
    $pageurl->param('roleid', $roleid);
}

// Finish the page setup.
// As the page URL contains the chosen user and role, the admin page has to be set as active navigation node explicitly.
$PAGE->set_url($pageurl);
navigation_node::override_active_url(new moodle_url('/admin/tool/roleassignmanager/assign.php'));
$PAGE->set_title(get_string('assignrolesrelativetomultipleusers', 'tool_roleassignmanager'));

if (!empty($userid) && !empty($roleid)) {
    // Create the selector for the users where the role is already assigned.
    $currentuserselector = new \tool_roleassignmanager\manager_user_selector(
        'removeselect',
        ['roleid' => $roleid, 'userid' => $userid, 'limituser' => true]
    );

    // Create the selector for the users where the role is not assigned yet.
    $potentialuserselector = new \tool_roleassignmanager\manager_user_selector(
        'addselect',
        ['roleid' => $roleid, 'userid' => $userid, 'limituser' => false]
    );

    // Process incoming role assignments.
    if (optional_param('add', false, PARAM_BOOL) && confirm_sesskey()) {
        $userstoassign = $potentialuserselector->get_selected_users();
        if (!empty($userstoassign)) {
            foreach ($userstoassign as $adduser) {
                // Create / get the user context and assign the role there.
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
                // Create / get the user context.
                $usercontext = context_user::instance($removeuser->id);

                // Unassign only roles which were assigned manually, do not mess with the assignments of other components.
                role_unassign($roleid, $userid, $usercontext->id, '');
            }

            $potentialuserselector->invalidate_selected_users();
            $currentuserselector->invalidate_selected_users();
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('assignrolesrelativetomultipleusers', 'tool_roleassignmanager'));

if (empty($userid)) {
    // Step 1: The user who should get the role is not chosen yet, show the user selector.
    $userselector = new core_role_check_users_selector('userid', []);

    echo $OUTPUT->box_start('generalbox boxwidthnormal boxaligncenter', 'chooseuser');
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl->out(false)]);
    echo $OUTPUT->heading(html_writer::label(get_string('selectauser', 'core_role'), 'userid'), 3);
    echo $userselector->display(true);
    echo html_writer::tag(
        'p',
        html_writer::empty_tag(
            'input',
            ['type' => 'submit', 'value' => get_string('selectauser', 'core_role'), 'class' => 'btn btn-primary']
        ),
        ['id' => 'chooseusersubmit']
    );
    echo html_writer::end_tag('form');
    echo $OUTPUT->box_end();
} else if (empty($roleid)) {
    // Step 2: The role is not chosen yet, show the table with the roles to choose from.
    echo $OUTPUT->heading(get_string('chooseroletoassign', 'core_role'), 3);

    $table = new html_table();
    $table->id = 'assignrole';
    $table->head = [get_string('role'), get_string('description')];
    $table->colclasses = ['leftalign role', 'leftalign'];
    $table->attributes['class'] = 'admintable generaltable';

    foreach ($assignableroles as $role) {
        $assignurl = new moodle_url($pageurl, ['roleid' => $role->id]);
        $table->data[] = [html_writer::link($assignurl, $role->localname), role_get_description($role)];
    }

    echo html_writer::table($table);
} else {
    // Step 3: The user and the role are chosen, show the form with the two user selectors.
    echo $OUTPUT->render_from_template('tool_roleassignmanager/assign_form', [
        'actionurl' => $pageurl->out(false),
        'sesskey' => sesskey(),
        'existingselector' => $currentuserselector->display(true),
        'potentialselector' => $potentialuserselector->display(true),
        'larrow' => $OUTPUT->larrow(),
        'rarrow' => $OUTPUT->rarrow(),
    ]);
    $PAGE->requires->js_init_call('M.core_role.init_add_assign_page');

    // Show a select to switch to another role.
    $rolenames = [];
    foreach ($assignableroles as $role) {
        $rolenames[$role->id] = $role->localname;
    }

    $select = new single_select($pageurl, 'roleid', $rolenames, $roleid, null);
    $select->label = get_string('assignanotherrole', 'core_role');
    echo html_writer::div($OUTPUT->render($select), 'backlink');
}

echo $OUTPUT->footer();
