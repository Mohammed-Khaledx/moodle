<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Upgrade script for the Sails message processor.
 *
 * @package    message_sails
 * @copyright  2026 Sails Plugin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Real upgrade hook (correct naming convention).
 *
 * @param int $oldversion Previously installed plugin version.
 * @return bool
 */
function xmldb_messageoutput_sails_upgrade($oldversion) {
    global $CFG, $DB;

    // Example: migrate from file-based credentials to config-based.
    if ($oldversion < 2026061600) {
        $legacy_key_path = $CFG->dataroot . '/message_sails/firebase_credentials.json';
        if (file_exists($legacy_key_path)) {
            $json = file_get_contents($legacy_key_path);
            if (!empty($json)) {
                set_config('firebase_json', $json, 'message_sails');
            }
        }
    }

    return true;
}

/**
 * Alias function that Moodle's upgradelib expects.
 * 
 * Moodle constructs the function name as 'xmldb_' . $plugin->fullname . '_upgrade'
 * where $plugin->fullname = 'message_sails', so it looks for:
 * xmldb_message_sails_upgrade()
 *
 * This wrapper simply delegates to the correctly-named function.
 *
 * @param int $oldversion Previously installed plugin version.
 * @return bool
 */
function xmldb_message_sails_upgrade($oldversion) {
    return xmldb_messageoutput_sails_upgrade($oldversion);
}