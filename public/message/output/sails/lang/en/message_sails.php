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
 * Language strings for the Sails message processor.
 *
 * @package    message_sails
 * @copyright  2026 Sails Plugin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Sails Push Notifications';
$string['output_sails'] = 'Sails Push Notifications';

// Admin settings strings
$string['settings_credentials'] = 'Firebase Service Account JSON';
$string['settings_credentials_desc'] = 'Paste the complete contents of your Firebase Service Account private key JSON file here. This is stored securely in the Moodle database and never exposed via the web server.';
$string['settings_credentials_help'] = 'You can download this JSON from your Firebase Console → Project Settings → Service Accounts → Generate new private key.';

// Error / status strings
$string['error_no_device'] = 'User has no registered Sails device.';
$string['error_no_token'] = 'Failed to retrieve FCM access token.';
$string['error_fcm_send'] = 'Failed to send FCM message. HTTP {$a}';
$string['error_invalid_json'] = 'Invalid Firebase JSON credentials.';
$string['status_success'] = 'Push notification sent successfully.';

// Privacy
$string['privacy:metadata'] = 'The Sails push notification plugin sends user data (name, message content) to Google Firebase Cloud Messaging (FCM) in order to deliver push notifications to mobile devices.';
$string['privacy:metadata:devicepushid'] = 'The unique FCM device token required to target the user\'s mobile device.';
$string['privacy:metadata:messagecontent'] = 'The message content is transmitted to FCM as the notification body.';
