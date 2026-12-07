@tool @tool_roleassignmanager
Feature: Assign a role relative to multiple users at once
  In order to make a user the parent or manager of several other users
  As an admin
  I need to assign a role in the user contexts of multiple users to one user in a single step

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email               |
      | parent1  | Paula     | Parent   | parent1@example.com |
      | child1   | Carl      | Child    | child1@example.com  |
      | child2   | Cora      | Child    | child2@example.com  |
      | child3   | Cleo      | Child    | child3@example.com  |
    # A role without an archetype can be assigned in all context levels, including the user context.
    And the following "roles" exist:
      | shortname  | name        |
      | parentrole | Parent role |

  Scenario: Only roles which can be assigned in the user context are offered
    Given I log in as "admin"
    When I navigate to "Users > Permissions > Assign roles relative to multiple users" in site administration
    And I set the field "userid" to "Paula Parent (parent1@example.com)"
    And I press "Select a user"
    Then I should see "Please choose a role to assign"
    And I should see "Parent role" in the "#assignrole" "css_element"
    And I should not see "Student" in the "#assignrole" "css_element"
    And I should not see "Manager" in the "#assignrole" "css_element"

  Scenario: Assign a role in the user contexts of multiple users
    Given I log in as "admin"
    And I navigate to "Users > Permissions > Assign roles relative to multiple users" in site administration
    And I set the field "userid" to "Paula Parent (parent1@example.com)"
    And I press "Select a user"
    And I click on "Parent role" "link" in the "#assignrole" "css_element"
    And I should see "Carl Child" in the "#addselect" "css_element"
    And I should see "Cora Child" in the "#addselect" "css_element"
    And I should see "Cleo Child" in the "#addselect" "css_element"
    # The user who gets the role is never offered as potential user.
    And I should not see "Paula Parent" in the "#addselect" "css_element"
    And I should not see "Child" in the "#removeselect" "css_element"
    When I set the field "addselect" to "Carl Child (child1@example.com), Cora Child (child2@example.com)"
    And I press "Add"
    Then I should see "Carl Child" in the "#removeselect" "css_element"
    And I should see "Cora Child" in the "#removeselect" "css_element"
    And I should not see "Cleo Child" in the "#removeselect" "css_element"
    And "Permissions" "link" should exist in the ".breadcrumb" "css_element"
    And I should see "Assign roles relative to multiple users" in the ".breadcrumb" "css_element"
    And I should see "Cleo Child" in the "#addselect" "css_element"
    And I should not see "Carl Child" in the "#addselect" "css_element"
    And I should not see "Cora Child" in the "#addselect" "css_element"

  Scenario: Unassign a role in the user contexts of multiple users
    Given the following "role assigns" exist:
      | user    | role       | contextlevel | reference |
      | parent1 | parentrole | User         | child1    |
      | parent1 | parentrole | User         | child2    |
      | parent1 | parentrole | User         | child3    |
    And I log in as "admin"
    And I navigate to "Users > Permissions > Assign roles relative to multiple users" in site administration
    And I set the field "userid" to "Paula Parent (parent1@example.com)"
    And I press "Select a user"
    And I click on "Parent role" "link" in the "#assignrole" "css_element"
    And I should see "Carl Child" in the "#removeselect" "css_element"
    And I should see "Cora Child" in the "#removeselect" "css_element"
    And I should see "Cleo Child" in the "#removeselect" "css_element"
    And I should not see "Child" in the "#addselect" "css_element"
    When I set the field "removeselect" to "Carl Child (child1@example.com), Cleo Child (child3@example.com)"
    And I press "Remove"
    Then I should see "Cora Child" in the "#removeselect" "css_element"
    And I should not see "Carl Child" in the "#removeselect" "css_element"
    And I should not see "Cleo Child" in the "#removeselect" "css_element"
    And I should see "Carl Child" in the "#addselect" "css_element"
    And I should see "Cleo Child" in the "#addselect" "css_element"

  Scenario: Role assignments of other users and of other roles are not shown as existing
    Given the following "roles" exist:
      | shortname | name       |
      | otherrole | Other role |
    And the following "role assigns" exist:
      | user    | role       | contextlevel | reference |
      | parent1 | otherrole  | User         | child1    |
      | child3  | parentrole | User         | child2    |
    And I log in as "admin"
    When I navigate to "Users > Permissions > Assign roles relative to multiple users" in site administration
    And I set the field "userid" to "Paula Parent (parent1@example.com)"
    And I press "Select a user"
    And I click on "Parent role" "link" in the "#assignrole" "css_element"
    Then I should not see "Child" in the "#removeselect" "css_element"
    And I should see "Carl Child" in the "#addselect" "css_element"
    And I should see "Cora Child" in the "#addselect" "css_element"

  @javascript
  Scenario: Search for a potential user and assign the role
    Given I log in as "admin"
    And I navigate to "Users > Permissions > Assign roles relative to multiple users" in site administration
    And I set the field "userid" to "Paula Parent (parent1@example.com)"
    And I press "Select a user"
    And I click on "Parent role" "link" in the "#assignrole" "css_element"
    And the "Add" "button" should be disabled
    And the "Remove" "button" should be disabled
    When I set the field "addselect_searchtext" to "Cora"
    # The Behat 'I should see' step doesn't work for optgroup labels.
    Then "optgroup[label*='Potential users matching'][label*=' (1)']" "css_element" should exist in the "#addselect" "css_element"
    And I set the field "addselect" to "Cora Child (child2@example.com)"
    And the "Add" "button" should be enabled
    And I press "Add"
    And "optgroup[label*='Existing users'][label*=' (1)']" "css_element" should exist in the "#removeselect" "css_element"
    And I should see "Cora Child" in the "#removeselect" "css_element"
    And I should not see "Cora Child" in the "#addselect" "css_element"

  Scenario: The tool can be used by non-admins who are allowed to manage roles
    Given the following "users" exist:
      | username | firstname | lastname |
      | manager1 | Mona      | Manager  |
    # The capability moodle/site:configview is required by Moodle core to get access to the site administration at all.
    And the following "roles" exist:
      | shortname   | name         | moodle/role:manage | moodle/site:configview |
      | rolemanager | Role manager | allow              | allow                  |
    And the following "role assigns" exist:
      | user     | role        | contextlevel | reference |
      | manager1 | rolemanager | System       |           |
    When I log in as "manager1"
    And I navigate to "Users > Permissions > Assign roles relative to multiple users" in site administration
    # This user is not allowed to see the user identity fields, thus the users are listed without their email address.
    And I set the field "userid" to "Paula Parent"
    And I press "Select a user"
    And I click on "Parent role" "link" in the "#assignrole" "css_element"
    And I set the field "addselect" to "Carl Child"
    And I press "Add"
    Then I should see "Carl Child" in the "#removeselect" "css_element"
