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
 * Admin tool "Assign roles relative to multiple users"
 *
 * @package    tool_roleassignmanager
 * @copyright  2025 Lukas "MuLu" Müller, lern.link GmbH <mulu@lernlink.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
 
require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/' . $CFG->admin . '/roles/lib.php');
require_once($CFG->libdir.'/adminlib.php');

admin_externalpage_setup('toolroleassignmanager');
$context = context_system::instance();

// Define parameters. Optional, user can choose them.
$userid = optional_param('userid', 0, PARAM_INT);
$roleid  = optional_param('roleid', 0, PARAM_INT);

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

// User not defined, show selector.
if (empty($userid)) {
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
// Role not defined, show table to select.
} else if (empty($roleid)) {
    $pageurl->param('userid', $userid);
    // Show UI for choosing a role to assign.

    // Print instruction.
    echo $OUTPUT->heading(get_string('chooseroletoassign', 'core_role'), 3);

    // Print overview table.
    $table = new html_table();
    $table->id = 'assignrole';
    $table->head = array(get_string('role'), get_string('description'));
    $table->colclasses = array('leftalign role', 'leftalign', 'centeralign userrole');
    $table->attributes['class'] = 'admintable generaltable';

    foreach ($assignableroles as $role) {
        $description = format_string($role->description);
        $assignurl = new moodle_url($pageurl, array('roleid'=>$role->id,'userid' => $userid));
        $row = array('<a href="'.$assignurl.'">'.$role->name.'</a>',
                $description);
        $table->data[] = $row;
    }
    
    echo html_writer::table($table);
} else {
    // Extend URL.
    $pageurl->param('userid', $userid);
    $pageurl->param('roleid', $roleid);
    
    // Create selector for assigned users.
    $currentuserselector = new \tool_roleassignmanager\manager_user_selector('removeselect', ['roleid' => $roleid, 'userid' => $userid, 'limituser' => true]);

    // Create selector for unassigned users. 
    $potentialuserselector = new \tool_roleassignmanager\manager_user_selector('addselect', ['roleid' => $roleid, 'userid' => $userid, 'limituser' => false]);
    
    // Process incoming role assignments.
    $errors = array();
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
    
?>
<form id="assignform" method="post" action="<?php echo $pageurl ?>"><div>
  <input type="hidden" name="sesskey" value="<?php echo sesskey() ?>" />

  <table id="assigningrole" summary="" class="admintable roleassigntable generaltable" cellspacing="0">
    <tr>
      <td id="existingcell">
          <p><label for="removeselect"><?php print_string('extusers', 'core_role'); ?></label></p>
          <?php $currentuserselector->display() ?>
      </td>
      <td id="buttonscell">
          <div id="addcontrols">
              <input name="add" id="add" type="submit" value="<?php echo $OUTPUT->larrow().'&nbsp;'.get_string('add'); ?>"
                     title="<?php print_string('add'); ?>" class="btn btn-secondary"/><br />
          </div>

          <div id="removecontrols">
              <input name="remove" id="remove" type="submit" value="<?php echo get_string('remove').'&nbsp;'.$OUTPUT->rarrow(); ?>"
                     title="<?php print_string('remove'); ?>" class="btn btn-secondary"/>
          </div>
      </td>
      <td id="potentialcell">
          <p><label for="addselect"><?php print_string('potusers', 'core_role'); ?></label></p>
          <?php $potentialuserselector->display() ?>
      </td>
    </tr>
  </table>
</div></form>

<?php
    $PAGE->requires->js_init_call('M.core_role.init_add_assign_page');

    if (!empty($errors)) {
        $msg = '<p>';
        foreach ($errors as $e) {
            $msg .= $e.'<br />';
        }
        $msg .= '</p>';
        echo $OUTPUT->box_start();
        echo $OUTPUT->notification($msg);
        echo $OUTPUT->box_end();
    }

    // Print a form to swap roles.
    echo '<div class="backlink">';
    
    $roleswithnames = [];
    foreach($assignableroles as $role) {
        $roleswithnames[$role->id] = $role->name;
    }

    $select = new single_select($pageurl, 'roleid', $roleswithnames, $roleid, null);
    $select->label = get_string('assignanotherrole', 'core_role');
    echo $OUTPUT->render($select);
    echo '</div>';
}
$PAGE->set_url($pageurl);

echo $OUTPUT->footer();