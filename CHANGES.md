moodle-tool_roleassignmanager
=============================

Changes
-------

### Unreleased

* 2026-12-07 - Cleanup: Do not include /admin/roles/lib.php anymore as the plugin does not use any function from this file.
* 2026-12-07 - Docs: Extend README.md, add UPGRADE.md and COPYING.txt and add the Github actions workflow for Moodle Plugin CI.
* 2026-12-07 - Tests: Add PHPUnit tests for the user selector and the access to the admin page and Behat tests for the user stories of the plugin.
* 2026-12-07 - Privacy: Implement the privacy API with a null provider as the plugin does not store any personal data itself.
* 2026-12-07 - Bugfix: The assign table was shown with cell borders on Moodle 5.1 and 5.2, the markup of the table is adopted from /admin/roles/assign.php in Moodle core 5.x now.
* 2026-12-07 - Bugfix: The list of the existing users was labelled as 'Potential users' and a debugging message was shown if the role was assigned by several components in the same user context.
* 2026-12-07 - Bugfix: Roles without a custom name were listed without any name, the localised role names and role descriptions are shown now.
* 2026-12-07 - Security: Verify that the chosen user is a real and active user and that the chosen role can be assigned in the user context before any role is assigned, escape the role names in the output and do not concatenate IDs into SQL queries anymore.
* 2026-12-07 - Make codechecker happy, including moving the inline HTML of the assign form to a Mustache template.
* 2026-12-07 - Prepare compatibility for Moodle 4.5, this release branch supports Moodle 4.5 up to Moodle 5.2 from now on.

### v1.0-r1

* 2025-07-30 - Initial version.
