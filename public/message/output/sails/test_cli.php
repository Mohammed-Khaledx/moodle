<?php
/**
 * CLI test script for the Sails message processor.
 *
 * Run from the Moodle root (outside public/):
 *   php tests/message_sails/test_send.php
 *
 * @package    message_sails
 * @copyright  2026 Sails Plugin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../public/config.php');
require_once($CFG->dirroot . '/message/output/lib.php');
require_once($CFG->dirroot . '/message/output/sails/message_output_sails.php');

echo "=== Sails Push Notification — CLI Test ===\n\n";

// Build a fake Moodle message event object.
$fake_event = new \stdClass();
$fake_event->id          = 999;
$fake_event->courseid    = 1;
$fake_event->smallmessage = 'Hello from Sails CLI test!';

$fake_event->userto = new \stdClass();
$fake_event->userto->id = 2; // Target admin user (change as needed).

try {
    $processor = new message_output_sails();
    echo "[OK] Processor instantiated.\n";

    $result = $processor->send_message($fake_event);

    if ($result) {
        echo "[OK] Message sent successfully.\n";
    } else {
        echo "[FAIL] send_message() returned false. Check Moodle debugging logs.\n";
    }

} catch (\Exception $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== Test complete ===\n";
