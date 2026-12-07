moodle-tool_roleassignmanager
=============================

[![Moodle Plugin CI](https://github.com/lernlink/moodle-tool_roleassignmanager/actions/workflows/moodle-plugin-ci.yml/badge.svg?branch=MOODLE_405_STABLE)](https://github.com/lernlink/moodle-tool_roleassignmanager/actions?query=workflow%3A%22Moodle+Plugin+CI%22+branch%3AMOODLE_405_STABLE)

Moodle admin tool which provides an interface to assign a role like a manager or parent role to one user in the user contexts of multiple other users at once, instead of assigning it in the user context of each user separately.


Requirements
------------

This plugin requires Moodle 4.5+

This release branch of the plugin supports Moodle 4.5 up to Moodle 5.2. If you are running Moodle 5.3 or newer, please use the latest release of the plugin instead.


Motivation for this plugin
--------------------------

Moodle core allows to assign roles in the context of a particular user. This mechanism is used, for example, to make a user the parent, mentor or line manager of another user and to let them see the profile, the grades or the reports of this user.

However, Moodle core only offers to assign such a role on the "Assign roles relative to this user" page of each single user. If a manager is responsible for a team of 30 employees, an admin has to open this page for 30 users and has to assign the manager role there again and again.

This tool turns the workflow around: The admin chooses the manager and the role once and is then able to pick all the users in whose user contexts the role should be assigned, on one single page.


Installation
------------

Install the plugin like any other plugin to folder
/admin/tool/roleassignmanager

See http://docs.moodle.org/en/Installing_plugins for details on installing Moodle plugins


Usage & Settings
----------------

After installing the plugin, it does not do anything to Moodle yet and it does not have any settings.

To use the plugin, please visit:
Site administration -> Users -> Permissions -> Assign roles relative to multiple users

There, you assign a role in three steps:

### 1. Select a user

Select the user who should get the role, i.e. the future manager or parent.

### 2. Choose a role

Choose the role which should be assigned. Only roles which are allowed to be assigned in the user context are offered here. If the list is empty, you have to create such a role on Site administration -> Users -> Permissions -> Define roles first and to tick the context type "User" there. See https://docs.moodle.org/en/Parent_role for an example.

### 3. Add or remove users

Now you see the well-known Moodle role assignment widget. On the right side, there are the potential users. Select one or multiple users there and press the "Add" button to assign the role to the user from step 1 in the user contexts of the selected users. On the left side, there are the existing users, i.e. the users in whose user contexts the role is already assigned. Select one or multiple users there and press the "Remove" button to unassign the role again.

Please note:

* The user from step 1 is never listed as potential user, thus you can't assign the role to a user in their own user context with this tool.
* The tool only removes role assignments which were made manually (with this tool or on the "Assign roles relative to this user" page of a user). Role assignments which were made by other plugins, for example by the Moodle core tool "Assign user roles to cohort", are listed as existing users, but remain untouched if you try to remove them.
* On Moodle Workplace, only the users of the current tenant are listed.


Capabilities
------------

This plugin does not add any additional capabilities.

The tool can be used by all users who have the Moodle core capability moodle/role:manage in the system context. By default, these are the site admins and the users with the manager role. As for every page within the site administration, non-admins additionally need the capability moodle/site:configview to get access to the site administration at all.

Please note: The tool does not consult the "Allow role assignments" matrix of Moodle core. A user who is allowed to manage roles is able to change this matrix anyway.


Scheduled Tasks
---------------

This plugin does not add any additional scheduled tasks.


Privacy
-------

This plugin does not store any personal data itself. The role assignments which are created with this plugin are stored and handled by Moodle core, exactly like the role assignments which are created on the Moodle core pages.


Theme support
-------------

This plugin is developed and tested on Moodle Core's Boost theme.
It should also work with Boost child themes, including Moodle Core's Classic theme. However, we can't support any other theme than Boost.


Plugin repositories
-------------------

This plugin is published and regularly updated in the Moodle Marketplace:
https://marketplace.moodle.com/plugins/tool_roleassignmanager

The latest development version can be found on Github:
https://github.com/lernlink/moodle-tool_roleassignmanager


Bug and problem reports
-----------------------

This plugin is carefully developed and thoroughly tested, but bugs and problems can always appear.

Please report bugs and problems on Github:
https://github.com/lernlink/moodle-tool_roleassignmanager/issues


Community feature proposals
---------------------------

The functionality of this plugin is primarily implemented for the needs of our clients and published as-is to the community. We are aware that members of the community will have other needs and would love to see them solved by this plugin.

Please issue feature proposals on Github:
https://github.com/lernlink/moodle-tool_roleassignmanager/issues

Please create pull requests on Github:
https://github.com/lernlink/moodle-tool_roleassignmanager/pulls


Paid support
------------

We are always interested to read about your issues and feature proposals or even get a pull request from you on Github. However, please note that our time for working on community Github issues is limited.

As certified Moodle Partner, we also offer paid support for this plugin. If you are interested, please have a look at our services on https://lern.link or get in touch with us directly via team@lernlink.de.


Moodle release support
----------------------

This plugin is only maintained for the most recent major release of Moodle as well as the most recent LTS release of Moodle. Bugfixes are backported to the LTS release. However, new features and improvements are not necessarily backported to the LTS release.

Apart from these maintained releases, previous versions of this plugin which work in legacy major releases of Moodle are still available as-is without any further updates in the Moodle Marketplace.

There may be several weeks after a new major release of Moodle has been published until we can do a compatibility check and fix problems if necessary. If you encounter problems with a new major release of Moodle - or can confirm that this plugin still works with a new major release - please let us know on Github.

If you are running a legacy version of Moodle, but want or need to run the latest version of this plugin, you can get the latest version of the plugin, remove the line starting with $plugin->requires from version.php and use this latest plugin version then on your legacy Moodle. However, please note that you will run this setup completely at your own risk. We can't support this approach in any way and there is an undeniable risk for erratic behavior.


Translating this plugin
-----------------------

This Moodle plugin is shipped with an english and a german language pack. All translations into other languages must be managed through AMOS (https://lang.moodle.org) by what they will become part of Moodle's official language pack.

Please contribute your translation into all other languages in AMOS where they will be reviewed by the official language pack maintainers for Moodle.


Right-to-left support
---------------------

This plugin has not been tested with Moodle's support for right-to-left (RTL) languages.
If you want to use this plugin with a RTL language and it doesn't work as-is, you are free to send us a pull request on Github with modifications.


Maintainers
-----------

The plugin is maintained by\
lern.link GmbH


Copyright
---------

The copyright of this plugin is held by\
lern.link GmbH

Individual copyrights of individual developers are tracked in PHPDoc comments and Git commits.


Initial copyright
-----------------

This plugin was initially built by\
Lukas "MuLu" Müller\
lern.link GmbH
