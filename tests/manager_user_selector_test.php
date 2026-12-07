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

#[\PHPUnit\Framework\Attributes\CoversClass(manager_user_selector::class)]
/**
 * Admin tool "Assign roles relative to multiple users" - Tests for the user selector
 *
 * The coverage is declared twice on purpose: with the annotation for PHPUnit 9 (Moodle 4.5)
 * and with the attribute for PHPUnit 11 (Moodle 5.0 and newer). The attribute has to be placed above
 * this comment as the Moodle code checker does not find the annotation otherwise.
 *
 * @package    tool_roleassignmanager
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tool_roleassignmanager\manager_user_selector
 */
final class manager_user_selector_test extends \advanced_testcase {
    /** @var int The ID of the role which is assigned in the tests. */
    protected int $roleid;

    /** @var \stdClass The user who gets the role assigned. */
    protected \stdClass $manager;

    /** @var \stdClass[] The users in whose user contexts the role is assigned. */
    protected array $children = [];

    /**
     * Create the role and the users which are used in all tests.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $this->roleid = create_role('Parent role', 'parentrole', '');
        set_role_contextlevels($this->roleid, [CONTEXT_USER]);

        $generator = $this->getDataGenerator();
        $this->manager = $generator->create_user(['firstname' => 'Paula', 'lastname' => 'Parent']);
        foreach (['Carl', 'Cora', 'Cleo'] as $firstname) {
            $this->children[$firstname] = $generator->create_user(['firstname' => $firstname, 'lastname' => 'Child']);
        }
    }

    /**
     * Create a selector for the role and the manager user of this test.
     *
     * @param bool $limituser True to get the selector for the existing users, false for the potential users.
     * @return manager_user_selector
     */
    protected function get_selector(bool $limituser): manager_user_selector {
        return new manager_user_selector(
            $limituser ? 'removeselect' : 'addselect',
            ['roleid' => $this->roleid, 'userid' => $this->manager->id, 'limituser' => $limituser]
        );
    }

    /**
     * Assign the role to the manager user in the user context of the given child.
     *
     * @param string $firstname The first name of the child.
     * @param string $component The component which creates the assignment, empty for a manual assignment.
     */
    protected function assign_in_context_of(string $firstname, string $component = ''): void {
        $usercontext = \context_user::instance($this->children[$firstname]->id);
        role_assign($this->roleid, $this->manager->id, $usercontext->id, $component);
    }

    /**
     * Get the IDs of all users which were found by a selector, regardless of the optgroup.
     *
     * @param array $result The result of manager_user_selector::find_users().
     * @return int[]
     */
    protected function get_user_ids(array $result): array {
        $userids = [];
        foreach ($result as $users) {
            foreach ($users as $user) {
                $userids[] = (int) $user->id;
            }
        }
        return $userids;
    }

    /**
     * Test that the role and the user are mandatory options.
     */
    public function test_missing_options(): void {
        $this->expectException(\coding_exception::class);
        new manager_user_selector('addselect', ['roleid' => $this->roleid]);
    }

    /**
     * Test both selectors as long as the role is not assigned anywhere.
     */
    public function test_find_users_without_assignments(): void {
        global $CFG;

        // There aren't any existing users.
        $this->assertSame([], $this->get_selector(true)->find_users(''));

        // All users are potential users, except the manager user itself and the guest user.
        $result = $this->get_selector(false)->find_users('');
        $this->assertSame([get_string('potusers', 'core_role')], array_keys($result));
        $userids = $this->get_user_ids($result);
        foreach ($this->children as $child) {
            $this->assertContains((int) $child->id, $userids);
        }
        $this->assertNotContains((int) $this->manager->id, $userids);
        $this->assertNotContains((int) $CFG->siteguest, $userids);
    }

    /**
     * Test both selectors after the role was assigned in some user contexts.
     */
    public function test_find_users_with_assignments(): void {
        $this->assign_in_context_of('Carl');
        $this->assign_in_context_of('Cora');

        // The existing users are exactly the users in whose context the role is assigned.
        $result = $this->get_selector(true)->find_users('');
        $this->assertSame([get_string('extusers', 'core_role')], array_keys($result));
        $this->assertEqualsCanonicalizing(
            [(int) $this->children['Carl']->id, (int) $this->children['Cora']->id],
            $this->get_user_ids($result)
        );

        // The potential users do not contain these users anymore.
        $userids = $this->get_user_ids($this->get_selector(false)->find_users(''));
        $this->assertContains((int) $this->children['Cleo']->id, $userids);
        $this->assertNotContains((int) $this->children['Carl']->id, $userids);
        $this->assertNotContains((int) $this->children['Cora']->id, $userids);
        $this->assertNotContains((int) $this->manager->id, $userids);
    }

    /**
     * Test that the assignments of other roles, of other users and in other context levels do not have any effect.
     */
    public function test_find_users_ignores_unrelated_assignments(): void {
        $generator = $this->getDataGenerator();

        // Another role for the manager user in the user context of Carl.
        $otherroleid = create_role('Other role', 'otherrole', '');
        role_assign($otherroleid, $this->manager->id, \context_user::instance($this->children['Carl']->id)->id);

        // The same role for another user in the user context of Cora.
        role_assign($this->roleid, $this->children['Cleo']->id, \context_user::instance($this->children['Cora']->id)->id);

        // The same role for the manager user in a course context.
        $course = $generator->create_course();
        role_assign($this->roleid, $this->manager->id, \context_course::instance($course->id)->id);

        $this->assertSame([], $this->get_selector(true)->find_users(''));

        $userids = $this->get_user_ids($this->get_selector(false)->find_users(''));
        foreach ($this->children as $child) {
            $this->assertContains((int) $child->id, $userids);
        }
    }

    /**
     * Test that a user is listed only once if the role was assigned by several components in the same user context.
     */
    public function test_find_users_with_assignments_of_several_components(): void {
        $this->assign_in_context_of('Carl');
        $this->assign_in_context_of('Carl', 'tool_cohortroles');

        $result = $this->get_selector(true)->find_users('');
        $this->assertSame([(int) $this->children['Carl']->id], $this->get_user_ids($result));
        $this->assertDebuggingNotCalled();

        $userids = $this->get_user_ids($this->get_selector(false)->find_users(''));
        $this->assertNotContains((int) $this->children['Carl']->id, $userids);
    }

    /**
     * Test that deleted and unconfirmed users are not listed.
     */
    public function test_find_users_ignores_deleted_and_unconfirmed_users(): void {
        $generator = $this->getDataGenerator();
        $unconfirmed = $generator->create_user(['confirmed' => 0]);
        $this->assign_in_context_of('Carl');
        $this->assign_in_context_of('Cora');
        delete_user($this->children['Carl']);
        delete_user($this->children['Cleo']);

        $result = $this->get_selector(true)->find_users('');
        $this->assertSame([(int) $this->children['Cora']->id], $this->get_user_ids($result));

        $userids = $this->get_user_ids($this->get_selector(false)->find_users(''));
        $this->assertNotContains((int) $this->children['Cleo']->id, $userids);
        $this->assertNotContains((int) $unconfirmed->id, $userids);
    }

    /**
     * Test the search within both selectors.
     */
    public function test_find_users_with_search(): void {
        $this->assign_in_context_of('Carl');

        // Search within the existing users.
        $result = $this->get_selector(true)->find_users('Carl');
        $this->assertSame([get_string('extusersmatching', 'core_role', 'Carl')], array_keys($result));
        $this->assertSame([(int) $this->children['Carl']->id], $this->get_user_ids($result));
        $this->assertSame([], $this->get_selector(true)->find_users('Cora'));

        // Search within the potential users.
        $result = $this->get_selector(false)->find_users('Cora');
        $this->assertSame([get_string('potusersmatching', 'core_role', 'Cora')], array_keys($result));
        $this->assertSame([(int) $this->children['Cora']->id], $this->get_user_ids($result));
        $this->assertSame([], $this->get_selector(false)->find_users('Carl'));
    }

    /**
     * Test the search for a custom profile field which is configured as user identity field.
     *
     * This especially covers the joins with the custom profile field tables which are added to the query.
     */
    public function test_find_users_with_custom_identity_field(): void {
        $generator = $this->getDataGenerator();
        $generator->create_custom_profile_field(['datatype' => 'text', 'shortname' => 'frog', 'name' => 'Favourite frog']);
        set_config('showuseridentity', 'email,profile_field_frog');
        $kermitfan = $generator->create_user(['firstname' => 'Fiona', 'lastname' => 'Fan', 'profile_field_frog' => 'Kermit']);

        // List and search the potential users.
        $userids = $this->get_user_ids($this->get_selector(false)->find_users(''));
        $this->assertContains((int) $kermitfan->id, $userids);
        $result = $this->get_selector(false)->find_users('Kermit');
        $this->assertSame([(int) $kermitfan->id], $this->get_user_ids($result));
        $this->assertSame('Kermit', reset($result)[$kermitfan->id]->profile_field_frog);

        // List and search the existing users.
        role_assign($this->roleid, $this->manager->id, \context_user::instance($kermitfan->id)->id);
        $this->assign_in_context_of('Carl');
        $result = $this->get_selector(true)->find_users('Kermit');
        $this->assertSame([(int) $kermitfan->id], $this->get_user_ids($result));
        $this->assertCount(2, $this->get_user_ids($this->get_selector(true)->find_users('')));
    }

    /**
     * Test that the users are not listed anymore if there are more users than the configured maximum.
     */
    public function test_find_users_with_too_many_users(): void {
        set_config('maxusersperpage', 2);

        $result = $this->get_selector(false)->find_users('');
        $this->assertSame([], $this->get_user_ids($result));
        $this->assertCount(2, $result);
        $this->assertStringContainsString('4', array_key_first($result));

        // As soon as the search narrows down the result, the users are listed again.
        $result = $this->get_selector(false)->find_users('Cleo');
        $this->assertSame([(int) $this->children['Cleo']->id], $this->get_user_ids($result));
    }
}
