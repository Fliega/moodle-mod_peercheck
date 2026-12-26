<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Selectors and steps for Behat scenarios.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_peercheck extends behat_base {
    /**
     * Names for parts of the page.
     *
     * @return behat_component_named_selector[]
     */
    public static function get_exact_named_selectors(): array {
        return [
            new behat_component_named_selector('Card', [
                "//*[contains(concat(' ', normalize-space(@class), ' '), ' mpc-card ')][contains(., %locator%)]",
            ]),
        ];
    }

    /**
     * Leaves the page at the next request, as Moodle does when it opens the login page after the session has ended.
     *
     * @Given /^the next request of the PeerCheck page leaves the page$/
     */
    public function the_next_request_leaves_the_page(): void {
        // Moodle 4.5 asks with XMLHttpRequest, later versions with fetch.
        $this->execute_script("(function() {
            var open = XMLHttpRequest.prototype.open;
            var leave = function() {
                var event = new Event('beforeunload', {cancelable: true});
                window.dispatchEvent(event);
                document.title = event.defaultPrevented ? 'asked' : 'left';
            };
            window.fetch = function() {
                leave();
                return Promise.reject(new TypeError('Failed to fetch'));
            };
            XMLHttpRequest.prototype.open = function(method) {
                leave();
                return open.call(this, method, 'data:,');
            };
        })()");
    }

    /**
     * Checks what happened when the page was left by a request.
     *
     * @Then /^the browser asked before the PeerCheck page was left$/
     */
    public function the_browser_asked(): void {
        $title = $this->evaluate_script('document.title');
        if ($title !== 'asked') {
            throw new ExpectationException("Expected a question, the title is {$title}", $this->getSession());
        }
    }

    /**
     * Checks whether the browser would ask before it leaves the page.
     *
     * @Then /^the browser (should|should not) ask before the PeerCheck page is left$/
     * @param string $should
     */
    public function the_browser_should_ask(string $should): void {
        $asks = $this->evaluate_script("(function() {
            var event = new Event('beforeunload', {cancelable: true});
            window.dispatchEvent(event);
            return event.defaultPrevented;
        })()");
        if ($asks !== ($should === 'should')) {
            $message = 'The page would be left ' . ($asks ? 'after' : 'without') . ' a question';
            throw new ExpectationException($message, $this->getSession());
        }
    }
}
