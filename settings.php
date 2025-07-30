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

defined('MOODLE_INTERNAL') || die;

// Check if the user has all of the required capabilities.
$context = context_system::instance();
$hasaccess = has_capability('moodle/role:manage', $context);

// Add this admin page only if the user has all of the required capabilities.
if ($hasaccess) {
    $str = get_string('assignrolesrelativetomultipleusers', 'tool_roleassignmanager');
    $url = new moodle_url('/admin/tool/roleassignmanager/assign.php');
    $ADMIN->add('roles', new admin_externalpage('toolroleassignmanager', $str, $url, 'moodle/role:manage'));
}
