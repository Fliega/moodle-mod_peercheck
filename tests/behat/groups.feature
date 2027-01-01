@mod @mod_peercheck @javascript
Feature: Groups and dates in a PeerCheck activity
  In order to use one activity for several seminars
  As a teacher
  I need learners and tutors to stay within their groups and dates to count for everybody

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tina      | Teacher  |
      | tutor1   | Theo      | Tutor    |
      | student1 | Sam       | One      |
      | student2 | Sue       | Two      |
      | student3 | Sid       | Three    |
      | student4 | Sol       | Four     |
      | student5 | Sky       | Five     |
    And the following "courses" exist:
      | fullname         | shortname |
      | Statistics A & B | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | tutor1   | C1     | teacher        |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | student4 | C1     | student        |
      | student5 | C1     | student        |
    And the following "groups" exist:
      | name      | course | idnumber | participation |
      | Seminar 1 | C1     | G1       | 1             |
      | Seminar 2 | C1     | G2       | 1             |
      | Chat      | C1     | G3       | 0             |
    And the following "group members" exist:
      | user     | group |
      | tutor1   | G1    |
      | student1 | G1    |
      | student2 | G1    |
      | student3 | G1    |
      | student4 | G2    |
      | tutor1   | G3    |
      | student4 | G3    |
    And the following config values are set as admin:
      | mindwell | 0 | mod_peercheck |

  Scenario: Learners and a tutor stay within their seminar
    Given the following "activities" exist:
      | activity  | name             | course | idnumber | requiredpairs | groupmode |
      | peercheck | Seminar question | C1     | pc1      | 1             | 1         |
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline      |
      | pc1      | student1 | First answer  |
      | pc1      | student2 | Second answer |
      | pc1      | student3 | Third answer  |
      | pc1      | student4 | Fourth answer |
      | pc1      | student5 | Fifth answer  |
    And the following "mod_peercheck > comparisons" exist:
      | activity | user     | winner        | loser        |
      | pc1      | student2 | First answer  | Third answer |
      | pc1      | student4 | Second answer | Third answer |
    When I am on the "pc1" "peercheck activity" page logged in as "student1"
    Then I should see "Second answer"
    And I should see "Third answer"
    And I click on "Response A is stronger" "radio"
    And I set the field "Why is it stronger?" to "It names the source and explains each of the three steps."
    And I press "Submit choice"
    And I should see "Responses of the cohort"
    And I should see "First answer"
    And I should not see "Fourth answer"
    And I should not see "Fifth answer"
    And I am on the "pc1" "peercheck activity" page logged in as "student5"
    And I should see "You are not in a group"
    And I should not see "First answer"
    And I am on the "pc1" "peercheck activity" page logged in as "tutor1"
    And I should see "3 / 3"
    And I should not see "Fourth answer"
    And I follow "Open report"
    And I should see "Sam One"
    And I should not see "Sol Four"
    And I should not see "Sky Five"
    And I follow "Comparisons"
    And I should see "Sue Two"
    And I should not see "Sol Four"

  Scenario: A learner comes too late and gets in when the teacher moves the date
    Given the following "activities" exist:
      | activity  | name          | course | idnumber | requiredpairs | timesubmitclose |
      | peercheck | Exit question | C1     | pc1      | 1             | ##yesterday##   |
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline      |
      | pc1      | student2 | Second answer |
      | pc1      | student3 | Third answer  |
    And I am on the "pc1" "peercheck activity" page logged in as "student1"
    And I should not see "Submit response"
    And I should not see "Second answer"
    And I am on the "pc1" "peercheck activity editing" page logged in as "teacher1"
    And I expand all fieldsets
    And I set the following fields to these values:
      | timesubmitclose[enabled] | 0 |
    And I press "Save and display"
    When I am on the "pc1" "peercheck activity" page logged in as "student1"
    And I set the field "Key takeaway" to "Late, but here"
    And I set the field "Response" to "Three studies show p<0.05."
    And I click on "How strong is your response compared with the others?" "field"
    And I press "Submit response"
    Then I should see "Second answer"
    And I should see "Third answer"
