Upgrading this plugin
=====================

This is an internal documentation for plugin developers with some notes what has to be considered when updating this plugin to a new Moodle major version.

General
-------

* Generally, this is a quite simple plugin with just one purpose.
* It does not have any database tables, settings, capabilities, JavaScript or CSS of its own. However, it reuses several widgets of Moodle core which are not part of a stable API.
* Thus, the upgrading effort is low, but the upstream changes have to be checked carefully.


Upstream changes
----------------

* The assign page of this plugin (assign.php and templates/assign_form.mustache) is adopted from /admin/roles/assign.php in Moodle core. You should have a look if anything important has changed there, especially within the markup of the table with the two user selectors (element IDs and CSS classes).
* The plugin does not ship the JavaScript and the styles for this table, it uses the ones from Moodle core instead:
  * The JS function M.core_role.init_add_assign_page in /admin/roles/module.js which enables and disables the "Add" and "Remove" buttons.
  * The styles for .roleassigntable in /theme/boost/scss/moodle/admin.scss.
* The user selector of this plugin (classes/manager_user_selector.php) extends user_selector_base from /user/selector/lib.php and is instantiated by /user/selector/search.php for the AJAX search. The user selector in the first step is core_role_check_users_selector from /admin/roles/classes/check_users_selector.php. You should have a look if anything important has changed in these files.
* The user selector calls \tool_tenant\tenancy::get_users_subquery() if it exists to limit the listed users to the current tenant on Moodle Workplace. This can't be tested without Moodle Workplace.


Automated tests
---------------

* The plugin has a good coverage with Behat tests which test all of the plugin's user stories.
* The query of the user selector and the access to the admin page are covered with PHPUnit tests.
* The Behat tests rely on the fact that a role which is created by the Behat data generator without an archetype can be assigned in all context levels.


Manual tests
------------

* There aren't any manual tests needed to upgrade this plugin, unless you have a Moodle Workplace instance at hand. In this case, you should verify that only the users of the current tenant are listed in the third step.


Visual checks
-------------

* The plugin does not ship any CSS or inline colours. Its pages are built with Moodle core widgets and one Mustache template which only uses CSS classes from Moodle core, so it follows the light and dark colour modes of the Boost theme (Moodle 5.3+) without any further ado.
* However, as the markup of the third step is a copy from Moodle core, you should have a look at all three steps of the tool in both colour modes and compare the third step with Site administration -> Users -> Permissions -> Assign system roles.
