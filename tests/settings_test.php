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

namespace tool_roleassignmanager;

#[\PHPUnit\Framework\Attributes\CoversNothing]
/**
 * Admin tool "Assign roles relative to multiple users" - Tests for the access to the admin page
 *
 * The assign page is protected by admin_externalpage_setup() which denies the access to every user
 * for whom the page is not part of the admin tree or who does not pass the access check of the page.
 *
 * The coverage is declared twice on purpose: with the annotation for PHPUnit 9 (Moodle 4.5)
 * and with the attribute for PHPUnit 11 (Moodle 5.0 and newer). The attribute has to be placed above
 * this comment as the Moodle code checker does not find the annotation otherwise.
 *
 * @package    tool_roleassignmanager
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class settings_test extends \advanced_testcase {
    /**
     * Check if the admin page of the plugin is accessible for the current user.
     *
     * @return bool
     */
    protected function page_is_accessible(): bool {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');

        $page = admin_get_root(true)->locate('toolroleassignmanager');
        return $page !== null && $page->check_access();
    }

    /**
     * Create a user who has got exactly the given capability in the system context.
     *
     * @param string $capability The capability to grant.
     * @return \stdClass The user.
     */
    protected function create_user_with_capability(string $capability): \stdClass {
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $roleid = $generator->create_role();
        assign_capability($capability, CAP_ALLOW, $roleid, \context_system::instance()->id, true);
        role_assign($roleid, $user->id, \context_system::instance()->id);
        accesslib_clear_all_caches_for_unit_testing();
        return $user;
    }

    /**
     * Test that the admin page is available for admins.
     */
    public function test_page_is_accessible_for_admin(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();
        $this->assertTrue($this->page_is_accessible());
    }

    /**
     * Test that the admin page is available for users who are allowed to manage roles.
     */
    public function test_page_is_accessible_with_capability(): void {
        $this->resetAfterTest(true);
        $this->setUser($this->create_user_with_capability('moodle/role:manage'));
        $this->assertTrue($this->page_is_accessible());
    }

    /**
     * Test that the admin page is not available for users who are only allowed to assign roles.
     */
    public function test_page_is_not_accessible_with_assign_capability_only(): void {
        $this->resetAfterTest(true);
        $this->setUser($this->create_user_with_capability('moodle/role:assign'));
        $this->assertFalse($this->page_is_accessible());
    }

    /**
     * Test that the admin page is not available for ordinary users and guests.
     */
    public function test_page_is_not_accessible_without_capability(): void {
        $this->resetAfterTest(true);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse($this->page_is_accessible());
        $this->setGuestUser();
        $this->assertFalse($this->page_is_accessible());
    }
}
