@mod @mod_peercheck @javascript
Feature: Setting up and following a PeerCheck activity
  In order to see how learners judge the work of others
  As a teacher
  I need to create an activity, read the report and act on reports

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tina      | Teacher  |
      | student1 | Sam       | One      |
      | student2 | Sue       | Two      |
      | student3 | Sid       | Three    |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |

  Scenario: A teacher creates an activity with a preset
    Given I am on the "Course 1" "course" page logged in as "teacher1"
    When I add a "peercheck" activity to course "Course 1" section "1"
    And I set the field "Name" to "Exit ticket 1"
    And I press "10-minute exit ticket"
    And I expand all fieldsets
    Then the field "Classroom mode" matches value "K-12 guided"
    And the field "Time limit for writing" matches value "10 minutes"
    And I set the field "Weight of the response (%)" to "10"
    And I press "Save and display"
    And I should see "The three weights have to add up to 100."
    And I expand all fieldsets
    And I set the field "Weight of the response (%)" to "40"
    And I press "Save and display"
    And I should see "Learners answer this question for each pair: Which answer shows clearer evidence?"
    And I navigate to "Settings" in current page administration
    And I set the following fields to these values:
      | Question for the comparison | Who explains p<0.05 & n>30 better? |
    And I press "Save and display"
    And I should see "Learners answer this question for each pair: Who explains p<0.05 & n>30 better?"

  @accessibility
  Scenario: A teacher reads the report, picks and hides responses
    Given the following "activities" exist:
      | activity  | name       | course | idnumber | requiredpairs |
      | peercheck | Sleep test | C1     | pc1      | 1             |
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline      |
      | pc1      | student1 | First answer  |
      | pc1      | student2 | Second answer |
      | pc1      | student3 | Third answer  |
    And the following "mod_peercheck > comparisons" exist:
      | activity | user     | winner        | loser        |
      | pc1      | student1 | Second answer | Third answer |
      | pc1      | student2 | First answer  | Third answer |
    When I am on the "pc1" "peercheck activity" page logged in as "student2"
    And I click on "Read full response" "button" in the "Third answer" "mod_peercheck > Card"
    And I click on "Report to teacher" "button" in the ".mpc-drawer" "css_element"
    And I set the field "Reason (optional)" to "It names a person"
    And I click on "Report to teacher" "button" in the ".mpc-ask" "css_element"
    And I should see "Thank you. Your teacher can see your report."
    And I am on the "pc1" "peercheck activity" page logged in as "teacher1"
    And I press "Recalculate now"
    And the page should meet accessibility standards with "wcag21aa, wcag22aa" extra tests
    And I follow "Open report"
    Then I should see "Sam One"
    And the page should meet accessibility standards with "wcag21aa, wcag22aa" extra tests
    And I click on "Open" "button" in the "Sid Three" "table_row"
    And I should see "It names a person"
    And I press "Hide response"
    And I click on "Hide response" "button" in the ".mpc-ask" "css_element"
    And I should see "Hidden" in the "Sid Three" "table_row"
    And I click on "Open" "button" in the "Sue Two" "table_row"
    And I press "Mark as instructor pick"
    And I follow "Comparisons"
    And I should see "Each row is one choice between two responses."
    And I should see "Sam One"
    And I am on the "pc1" "peercheck activity" page logged in as "student2"
    And I should see "Instructor pick"
    And I should not see "Third answer"
