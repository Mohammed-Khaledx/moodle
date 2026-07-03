<?php
// 1. Define CLI context before bootstrapping Moodle
define('CLI_SCRIPT', true);

// 2. Step 5 levels up to hit the repository root where config.php lives
require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/message/output/sails/message_output_sails.php');
global $DB; 

// 3. Force full developer debugging to print directly to the terminal screen
error_reporting(E_ALL);
ini_set('display_errors', '1');
$CFG->debug = (DEBUG_DEVELOPER | E_ALL);
$CFG->debugdisplay = 1;

echo "=== Starting Sails Push Notification Baby-Step Test ===\n";

// 4. Mock the standard Moodle event object
$eventdata = new stdClass();
$eventdata->id = 999;
$eventdata->courseid = 1;
$eventdata->smallmessage = "Hello from the Sails baby-step testing harness!";

// Fetch user ID 2 (the admin user we created the fake token for)
$eventdata->userto = $DB->get_record('user', array('id' => 2));

if (!$eventdata->userto) {
    die("❌ Error: Could not find a Moodle user with ID 2. Adjust the ID to a valid user.\n");
}

echo "Targeting User: " . $eventdata->userto->username . " (ID: " . $eventdata->userto->id . ")\n";

// 5. Initialize the processor and execute
$processor = new message_output_sails();
echo "Executing send_message()...\n\n";

$result = $processor->send_message($eventdata);

echo "\n=== Test Finished ===\n";
if ($result) {
    echo "Result: TRUE (The system considers execution successful)\n";
} else {
    echo "Result: FALSE (The pipeline caught an error or registration failure)\n";
}