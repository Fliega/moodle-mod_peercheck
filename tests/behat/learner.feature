@mod @mod_peercheck @javascript
Feature: Writing, comparing and reading in a PeerCheck activity
  In order to learn from the answers of others
  As a student
  I need to write a response, compare pairs and read the results

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Tina      | Teacher  |
      | student1 | Sam       | One      |
      | student2 | Sue       | Two      |
      | student3 | Sid       | Three    |
      | student4 | Sol       | Four     |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 1 | C1        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | student4 | C1     | student        |
    And the following config values are set as admin:
      | mindwell | 0 | mod_peercheck |

  @accessibility
  Scenario: A student writes a response, compares a pair and reads the results
    Given the following "activities" exist:
      | activity  | name       | course | idnumber | requiredpairs | intro              | completion | completionsubmitandreview |
      | peercheck | Sleep test | C1     | pc1      | 1             | Explain the result | 2          | 1                         |
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline      | content                        |
      | pc1      | student2 | Second answer | It holds for n<30 and **more** |
      | pc1      | student3 | Third answer  | It names one source            |
    When I am on the "pc1" "peercheck activity" page logged in as "student1"
    Then I should see "0 of 3 steps completed"
    And the page should meet accessibility standards with "wcag21aa, wcag22aa" extra tests
    And I set the field "Key takeaway" to "Sleep improves memory"
    And I set the field "Response" to "Three studies with 450 people show it, p<0.05."
    And I press "Submit response"
    And I should see "Move the slider to say how strong your response is."
    And I click on "How strong is your response compared with the others?" "field"
    And I press "Submit response"
    And I should see "Which response provides stronger empirical evidence?"
    And I should see "It holds for n<30 and more"
    And I should not see "Sue Two"
    And the "Submit choice" "button" should be disabled
    And the page should meet accessibility standards with "wcag21aa, wcag22aa" extra tests
    And I click on "Response A is stronger" "radio"
    And I press "It shows clearer evidence, because"
    And I set the field "Why is it stronger?" to "It shows clearer evidence, because it names the source and the sample."
    And I press "Submit choice"
    And I should see "Your calibration check"
    And I should see "Responses of the cohort"
    And I press "Open my response"
    And I should see "Three studies with 450 people show it, p<0.05."
    And the page should meet accessibility standards with "wcag21aa, wcag22aa" extra tests

  Scenario: A student votes for a response, asks a question and gets a reply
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
    When I am on the "pc1" "peercheck activity" page logged in as "student1"
    And I click on "Read full response" "button" in the "Second answer" "mod_peercheck > Card"
    And I set the field "Ask the author a question" to "How large was the sample?"
    And I press "Ask"
    Then I should see "A peer asks: How large was the sample?"
    And I am on the "pc1" "peercheck activity" page logged in as "student2"
    And I press "Open my response"
    And I set the field "Reply" to "450 people."
    And I press "Reply"
    And I should see "Author: 450 people."

  Scenario: A student waits until there are enough responses
    Given the following "activities" exist:
      | activity  | name       | course | idnumber | requiredpairs |
      | peercheck | Sleep test | C1     | pc1      | 2             |
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline     |
      | pc1      | student1 | First answer |
    When I am on the "pc1" "peercheck activity" page logged in as "student1"
    Then I should see "Waiting for others"
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline      |
      | pc1      | student2 | Second answer |
      | pc1      | student3 | Third answer  |
    And I press "Check again"
    And I should see "Response A is stronger"

  Scenario: A learner at school uses sentence starters and improves the answer
    Given the following "activities" exist:
      | activity  | name        | course | idnumber | requiredpairs | classmode | timelimit | revisiontime |
      | peercheck | Exit ticket | C1     | pc1      | 1             | k12       | 600       | 180          |
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline      |
      | pc1      | student2 | Second answer |
      | pc1      | student3 | Third answer  |
    When I am on the "pc1" "peercheck activity" page logged in as "student1"
    And I press "Start writing"
    And I should see "Time left:"
    And I set the field "Key takeaway" to "Plants need light"
    And I set the field "Response" to "They make sugar from light and air."
    And I press "Submit response"
    And I click on "Response B is stronger" "radio"
    And I press "It uses a better example, because"
    And I press "Submit choice"
    Then I should see "The five answers your class found strongest."
    And I should not see "Your calibration check"
    And I press "Improve my answer"
    And I set the field "Your improved answer" to "They make sugar from light, air and water."
    And I press "Save improved answer"
    And I should see "They make sugar from light, air and water."

  Scenario: Texts that the site has not stored are not given up when the page is left
    Given the following "activities" exist:
      | activity  | name       | course | idnumber | requiredpairs |
      | peercheck | Sleep test | C1     | pc1      | 1             |
    And the following "mod_peercheck > responses" exist:
      | activity | user     | headline      |
      | pc1      | student1 | First answer  |
      | pc1      | student2 | Second answer |
      | pc1      | student3 | Third answer  |
    And I am on the "pc1" "peercheck activity" page logged in as "student1"
    And the browser should not ask before the PeerCheck page is left
    When I set the field "Why is it stronger?" to "It names the source."
    Then the browser should ask before the PeerCheck page is left

  Scenario: A reason survives the end of the login
    Given the following "users" exist:
      | username        | firstname | lastname    |
      | marybrindlewood | Mary      | Brindlewood |
    And the following "course enrolments" exist:
      | user            | course | role    |
      | marybrindlewood | C1     | student |
    And the following "activities" exist:
      | activity  | name       | course | idnumber | requiredpairs |
      | peercheck | Sleep test | C1     | pc1      | 1             |
    And the following "mod_peercheck > responses" exist:
      | activity | user            | headline      |
      | pc1      | marybrindlewood | First answer  |
      | pc1      | student2        | Second answer |
      | pc1      | student3        | Third answer  |
    And I am on the "pc1" "peercheck activity" page logged in as "marybrindlewood"
    And I click on "Response B is stronger" "radio"
    And I set the field "Why is it stronger?" to "It names the source and says that p<0.05 is not enough."
    And I open a tab named "Second" on the "Homepage" page
    And I log out
    And I switch to the main window
    When I press "Submit choice"
    Then I should see "You are no longer logged in."
    And the field "Why is it stronger?" matches value "It names the source and says that p<0.05 is not enough."
    And I switch to "Second" tab
    And I log in as "marybrindlewood"
    And I switch to the main window
    And I press "Submit choice"
    And I should see "Your calibration check"
    And I reload the page
    And I should see "Your calibration check"

  Scenario: Somebody hands in the same response from two tabs
    Given the following "activities" exist:
      | activity  | name       | course | idnumber | requiredpairs |
      | peercheck | Sleep test | C1     | pc1      | 1             |
    And I am on the "pc1" "peercheck activity" page logged in as "student1"
    And I set the field "Key takeaway" to "Written in the first tab"
    And I set the field "Response" to "Three studies show it."
    And I click on "How strong is your response compared with the others?" "field"
    And I open a tab named "Second" on the "pc1" "peercheck activity" page
    And I set the field "Key takeaway" to "Written in the second tab"
    And I set the field "Response" to "Four studies show it."
    And I click on "How strong is your response compared with the others?" "field"
    When I press "Submit response"
    And I should see "Waiting for others"
    And I switch to the main window
    And I press "Submit response"
    Then I should see "You have already submitted your response."
    And the field "Response" matches value "Three studies show it."
