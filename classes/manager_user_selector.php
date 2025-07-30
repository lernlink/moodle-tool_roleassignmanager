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

namespace tool_roleassignmanager;

// Require the base libs.
require_once ($CFG->dirroot . '/user/selector/lib.php');
require_once ($CFG->libdir . '/datalib.php');

class manager_user_selector extends \user_selector_base {
    protected $roleid = 0;
    protected $userid = 0;
    protected $limituser = false;
    
    public function __construct($name, $options) {
        global $CFG;
        
        // For searching all fields.
        $options['includecustomfields'] = true;
        
        // The used role.
        $this->roleid = $options['roleid'];
        
        // The user id that will be assigned as manager.
        $this->userid = $options['userid'];
        
        // Limit users or exclude users?
        $this->limituser = $options['limituser'];
        
        parent::__construct($name, $options);
    }
    
    public function find_users($search) {
        global $DB;

        // Get all users already assigned.
        $sql = 'SELECT c.instanceid, c.instanceid as cid2
                FROM {role_assignments} ra
                INNER JOIN {context} c ON c.id = ra.contextid
                WHERE ra.roleid = :roleid AND c.contextlevel = :contextuser AND ra.userid = :userid';

        $params = ['contextuser' => CONTEXT_USER, 'roleid' => $this->roleid, 'userid' => $this->userid];
        $selecteduser = $DB->get_records_sql_menu($sql, $params);

        // Build search SQL.
        list($wherecondition, $params) = $this->search_sql($search, 'u');
        
        $params = array_merge($params, $this->userfieldsparams);
        
        $fields      = 'SELECT u.id, ' . $this->userfieldsselects;
        $countfields = 'SELECT COUNT(1)';

        // If Moodle WP only tenant users.
        $tenantcondition = component_class_callback('tool_tenant\\tenancy', 'get_users_subquery', [true, true, 'u.id'], '');
        
        $sql = " FROM {user} u
                      $this->userfieldsjoin
                WHERE $tenantcondition  $wherecondition";

        // If we want to limit to some users AND we have some users to limit.
        if ($this->limituser && !empty($selecteduser)) {
            [$insql, $inparams] = $DB->get_in_or_equal($selecteduser, SQL_PARAMS_NAMED);
            
            $sql .= " AND u.id $insql";
            $params = array_merge($params, $inparams);
        // We want to limit to some users, but no user given.
        } else if ($this->limituser && empty($selecteduser)) {
            // Empty array of users.
            return [];
        // We want to exclude some users and also have some users to exclude.
        } else if ($this->limituser == false && !empty($selecteduser)) {
            // Exclude users.
            [$insql, $inparams] = $DB->get_in_or_equal($selecteduser, SQL_PARAMS_NAMED, 'param', false);
            
            $sql .= " AND u.id $insql";
            $params = array_merge($params, $inparams);
        }

        // Do not allow the current user we manage.
        $sql .= " AND u.id != " . $this->userid;
        
        list($sort, $sortparams) = users_order_by_sql('', $search, $this->accesscontext, $this->userfieldsmappings);
        $order = ' ORDER BY ' . $sort;

        if (!$this->is_validating()) {
            $potentialmemberscount = $DB->count_records_sql($countfields . $sql, $params);
            if ($potentialmemberscount > $this->maxusersperpage) {
                return $this->too_many_results($search, $potentialmemberscount);
            }
        }

        $availableusers = $DB->get_records_sql($fields . $sql . $order, array_merge($params, $sortparams));

        if (empty($availableusers)) {
            return array();
        }

        if ($search) {
            $groupname = get_string('potusersmatching', 'core_role', $search);
        } else {
            $groupname = get_string('potusers', 'core_role');
        }

        return array($groupname => $availableusers);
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