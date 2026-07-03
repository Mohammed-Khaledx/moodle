<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Real install hook (correct naming convention).
 */
function xmldb_messageoutput_sails_install() {
    global $CFG;

    // Initialize plugin configuration with empty Firebase credentials.
    set_config('firebase_json', '', 'message_sails');

    // Ensure the secure credentials directory exists in moodledata.
    $credentials_dir = $CFG->dataroot . '/message_sails';
    if (!is_dir($credentials_dir)) {
        make_writable_directory($credentials_dir);
    }

    return true;
}

/**
 * Alias that Moodle's upgradelib expects.
 */
function xmldb_message_sails_install() {
    //  $processor = new stdClass();
    // $processor->name    = 'email';
    // $processor->enabled = 1; // Email is enabled by default
    // $DB->insert_record('message_processors', $processor);
    return xmldb_messageoutput_sails_install();
}

// <?php
// defined('MOODLE_INTERNAL') || die();

// /**
//  * Install hook for message_sails output plugin.
//  *
//  * @return bool
//  */
// function xmldb_messageoutput_sails_install() {
//     global $DB, $CFG;

//     // REQUIRED: Register as a message processor
//     if (!$DB->record_exists('message_processors', array('name' => 'sails'))) {
//         $processor = new stdClass();
//         $processor->name    = 'sails';
//         $processor->enabled = 0; // Start disabled — admin enables manually
//         $DB->insert_record('message_processors', $processor);
//     }

//     // Initialize plugin config
//     set_config('firebase_json', '', 'message_sails');

//     // Create secure directory in moodledata
//     $credentials_dir = $CFG->dataroot . '/message_sails';
//     if (!is_dir($credentials_dir)) {
//         make_writable_directory($credentials_dir);
//     }

//     return true;
// }

// /**
//  * Alias for Moodle's upgradelib naming convention.
//  */
// function xmldb_message_sails_install() {
//     return xmldb_messageoutput_sails_install();
// }