<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Real uninstall hook.
 */
function xmldb_messageoutput_sails_uninstall() {
    global $CFG;

    unset_all_config_for_plugin('message_sails');

    $credentials_dir = $CFG->dataroot . '/message_sails';
    if (is_dir($credentials_dir)) {
        fulldelete($credentials_dir);
    }

    return true;
}

/**
 * Alias that Moodle's upgradelib expects.
 */
function xmldb_message_sails_uninstall() {
    return xmldb_messageoutput_sails_uninstall();
}