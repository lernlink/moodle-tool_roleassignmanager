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
 * Admin tool "Assign roles relative to multiple users" - User selector
 *
 * @package    tool_roleassignmanager
 * @copyright  2025 Lukas "MuLu" Müller, lern.link GmbH <mulu@lernlink.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_roleassignmanager;

defined('MOODLE_INTERNAL') || die();

// Require the base libs.
global $CFG;
require_once($CFG->dirroot . '/user/selector/lib.php');

/**
 * User selector for the users in whose user context the role is (or can be) assigned to the given user.
 *
 * @package    tool_roleassignmanager
 * @copyright  2025 Lukas "MuLu" Müller, lern.link GmbH <mulu@lernlink.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager_user_selector extends \user_selector_base {
    /** @var int The ID of the role which is assigned. */
    protected $roleid = 0;

    /** @var int The ID of the user who gets the role assigned in the user contexts of the selected users. */
    protected $userid = 0;

    /** @var bool True to list only the users where the role is already assigned, false to list all the other users. */
    protected $limituser = false;

    /**
     * Constructor.
     *
     * @param string $name The control name/id for use in the HTML.
     * @param array $options Other options needed to construct this selector, especially 'roleid', 'userid' and 'limituser'.
     */
    public function __construct($name, $options) {
        // The role and the user are mandatory.
        if (empty($options['roleid']) || empty($options['userid'])) {
            throw new \coding_exception('The options roleid and userid are required for the manager_user_selector.');
        }

        // Search in all user identity fields, including the custom profile fields.
        $options['includecustomfields'] = true;

        // The role which is assigned.
        $this->roleid = (int) $options['roleid'];

        // The user who gets the role assigned.
        $this->userid = (int) $options['userid'];

        // List only the users where the role is already assigned or all the other users?
        $this->limituser = !empty($options['limituser']);

        parent::__construct($name, $options);
    }

    /**
     * Search the database for users matching the $search string and the criteria of this selector.
     *
     * @param string $search The search string.
     * @return array An array of arrays of users. The array keys of the outer array are the optgroup names.
     */
    public function find_users($search) {
        global $DB;

        // Build the search SQL.
        [$wherecondition, $params] = $this->search_sql($search, 'u');
        $params = array_merge($params, $this->userfieldsparams);

        $fields = 'SELECT u.id, ' . $this->userfieldsselects;
        $countfields = 'SELECT COUNT(1)';

        // If we are running on Moodle Workplace, list only the users of the current tenant.
        $tenantcondition = component_class_callback('tool_tenant\\tenancy', 'get_users_subquery', [true, true, 'u.id'], '');

        // Limit the list to the users in whose user context the role is already assigned to the given user
        // or exclude exactly these users from the list.
        $assignedcondition = $this->limituser ? 'IN' : 'NOT IN';
        $params['assignedroleid'] = $this->roleid;
        $params['assigneduserid'] = $this->userid;
        $params['assignedcontextlevel'] = CONTEXT_USER;

        // And never list the given user itself.
        $params['manageduserid'] = $this->userid;

        $sql = " FROM {user} u
                      $this->userfieldsjoin
                WHERE $tenantcondition $wherecondition
                      AND u.id $assignedcondition (
                          SELECT c.instanceid
                            FROM {role_assignments} ra
                            JOIN {context} c ON c.id = ra.contextid
                           WHERE ra.roleid = :assignedroleid
                                 AND ra.userid = :assigneduserid
                                 AND c.contextlevel = :assignedcontextlevel
                      )
                      AND u.id <> :manageduserid";

        [$sort, $sortparams] = users_order_by_sql('u', $search, $this->accesscontext, $this->userfieldsmappings);
        $order = ' ORDER BY ' . $sort;

        if (!$this->is_validating()) {
            $userscount = $DB->count_records_sql($countfields . $sql, $params);
            if ($userscount > $this->maxusersperpage) {
                return $this->too_many_results($search, $userscount);
            }
        }

        $availableusers = $DB->get_records_sql($fields . $sql . $order, array_merge($params, $sortparams));

        if (empty($availableusers)) {
            return [];
        }

        // Pick the optgroup name depending on the type of the list.
        $stringprefix = $this->limituser ? 'extusers' : 'potusers';
        if ($search) {
            $groupname = get_string($stringprefix . 'matching', 'core_role', $search);
        } else {
            $groupname = get_string($stringprefix, 'core_role');
        }

        return [$groupname => $availableusers];
    }

    /**
     * Add custom options for JS-hash.
     *
     * @return array All options available for this selector.
     */
    protected function get_options() {
        $options = parent::get_options();
        $options['roleid'] = $this->roleid;
        $options['userid'] = $this->userid;
        $options['limituser'] = $this->limituser;
        return $options;
    }
}
