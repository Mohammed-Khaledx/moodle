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
 * Message processor class for the Sails push notification output plugin.
 *
 * Integrates with Google Firebase Cloud Messaging (FCM) v1 API to deliver
 * push notifications to mobile devices registered via the Sails mobile app.
 *
 * @package    message_sails
 * @copyright  2026 Sails Plugin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/message/output/lib.php');

/**
 * Sails push notification message output class.
 */
class message_output_sails extends message_output
{

    /** @var string FCM v1 API base URL */
    const FCM_API_BASE = 'https://fcm.googleapis.com/v1/projects/';

    /** @var string FCM messaging scope */
    const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /** @var string Plugin component name */
    const COMPONENT = 'message_sails';

    /** @var string App ID used to filter user devices */
    const APP_ID = 'moodle-sails';

    /**
     * Write a timestamped entry to the push log file.
     *
     * @param string $message
     */
    private static function log(string $message): void
    {
        global $CFG;
        $logdir = $CFG->dataroot . '/message_sails';
        if (!is_dir($logdir)) {
            @mkdir($logdir, 0777, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n";
        @file_put_contents($logdir . '/push_log.txt', $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Send a push notification via FCM.
     *
     * @param object $eventdata Standard Moodle message event data object.
     * @return bool True on success, false on failure.
     */
    public function send_message($eventdata)
    {
        global $DB, $CFG;

        // 1. Validate recipient.
        $recipient_id = $eventdata->userto->id ?? null;
        if (!$recipient_id) {
            self::log('Missing recipient user object.');
            debugging('message_sails: Missing recipient user object.', DEBUG_DEVELOPER);
            return false;
        }

        self::log("send_message called → userid={$recipient_id}, component=" . ($eventdata->component ?? 'N/A') . ", name=" . ($eventdata->name ?? 'N/A'));

        // 2. Fetch ALL registered devices for this user (supports multi-device).
        $devices = $DB->get_records('user_devices', [
            'userid' => $recipient_id,
            'appid'  => self::APP_ID,
        ]);

        if (empty($devices)) {
            self::log("No devices found for user {$recipient_id}.");
            debugging("message_sails: User ID {$recipient_id} has no registered '" . self::APP_ID . "' device.", DEBUG_DEVELOPER);
            return true;
        }

        $device_ids = implode(', ', array_keys($devices));
        self::log("Found devices: [{$device_ids}]");

        // 3. Load Firebase credentials.
        $key_file_path = $CFG->dataroot . '/message_sails/moodle-sails-firebase-adminsdk-fbsvc-75c16ab9f0.json';
        if (!file_exists($key_file_path)) {
            self::log('Firebase key file not found at ' . $key_file_path);
            debugging('message_sails: Firebase key file not found at ' . $key_file_path, DEBUG_DEVELOPER);
            return false;
        }
        $credentials_json = file_get_contents($key_file_path);

        $key_data = json_decode($credentials_json, true);
        if (json_last_error() !== JSON_ERROR_NONE || empty($key_data['project_id'])) {
            self::log('Invalid Firebase JSON credentials (invalid or missing project_id).');
            debugging('message_sails: Invalid Firebase JSON credentials.', DEBUG_DEVELOPER);
            return false;
        }

        $project_id = $key_data['project_id'];
        self::log("Firebase project_id = {$project_id}");

        // 4. Obtain Google OAuth access token once (reusable for all devices).
        try {
            $this->ensure_google_sdk_loaded();

            $client = new \Google\Client();
            $client->setAuthConfig($key_data);
            $client->addScope(self::FCM_SCOPE);

            $accessTokenObj = $client->fetchAccessTokenWithAssertion();
            $access_token = $accessTokenObj['access_token'] ?? null;

            if (!$access_token) {
                throw new \Exception('Token object returned but access_token is empty.');
            }

            self::log('Google OAuth token obtained successfully.');
        } catch (\Exception $e) {
            self::log('Google SDK auth error: ' . $e->getMessage());
            debugging('message_sails: Google SDK auth error: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }

        // 5. Extract notification content.
        $alert_title = '';
        if (!empty($eventdata->subject)) {
            $alert_title = $eventdata->subject;
        } else if (!empty($eventdata->smallmessage)) {
            $alert_title = $eventdata->smallmessage;
        } else {
            $alert_title = 'Sails Alert';
        }

        $alert_body = '';
        if (!empty($eventdata->smallmessage)) {
            $alert_body = $eventdata->smallmessage;
        } else if (!empty($eventdata->subject)) {
            $alert_body = $eventdata->subject;
        } else if (!empty($eventdata->fullmessage)) {
            $alert_body = $eventdata->fullmessage;
        } else {
            $alert_body = 'New notification received.';
        }

        // Strip HTML tags (no format_string to avoid filter modifications).
        $alert_title_raw = $alert_title;
        $alert_body_raw = $alert_body;
        $alert_title = strip_tags($alert_title);
        $alert_body = strip_tags($alert_body);

        self::log("Title (raw→clean): '{$alert_title_raw}' → '{$alert_title}'");
        self::log("Body  (raw→clean): '{$alert_body_raw}' → '{$alert_body}'");

        // Guard against empty body after stripping.
        if (trim($alert_body) === '') {
            $alert_body = 'You have a new notification.';
            self::log('Body was empty after strip_tags — using fallback.');
        }
        if (trim($alert_title) === '') {
            $alert_title = 'Sails Alert';
            self::log('Title was empty after strip_tags — using fallback.');
        }

        // 6. Send to each device.
        $success_count = 0;
        $total_devices = count($devices);
        $url = self::FCM_API_BASE . $project_id . '/messages:send';

        foreach ($devices as $device) {
            if (empty($device->pushid)) {
                self::log("Device id={$device->id}: skipping (empty pushid).");
                continue;
            }

            $msg_payload = [
                'message' => [
                    'token' => $device->pushid,
                    'notification' => [
                        'title' => $alert_title,
                        'body' => $alert_body,
                    ],
                    'data' => [
                        'title' => $alert_title,
                        'body' => $alert_body,
                        'app' => 'moodle-sails',
                        'messageid' => (string)($eventdata->id ?? 0),
                        'courseid' => (string)($eventdata->courseid ?? 0),
                        'timestamp' => (string)time(),
                    ],
                ],
            ];

            $payload_json = json_encode($msg_payload);
            self::log("Device id={$device->id}: pushid={$device->pushid}");
            self::log('FCM payload (' . strlen($payload_json) . ' bytes)');

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => $url,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $access_token,
                    'Content-Type: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POSTFIELDS     => $payload_json,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);

            $response   = curl_exec($curl);
            $http_code  = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($curl);
            curl_close($curl);

            if ($curl_error) {
                self::log("Device id={$device->id}: cURL error — {$curl_error}");
                debugging("message_sails: cURL error for device {$device->id}: {$curl_error}", DEBUG_DEVELOPER);
                continue;
            }

            if ($http_code !== 200) {
                self::log("Device id={$device->id}: FCM returned HTTP {$http_code} — {$response}");
                debugging("message_sails: FCM returned HTTP {$http_code} for device {$device->id}. Response: {$response}", DEBUG_DEVELOPER);
                continue;
            }

            self::log("Device id={$device->id}: FCM 200 OK ✓");
            $success_count++;
        }

        $result = ($success_count > 0 || $total_devices === 0);
        self::log("Result: {$success_count}/{$total_devices} devices sent → " . ($result ? 'SUCCESS' : 'FAILURE'));

        if ($success_count === 0 && $total_devices > 0) {
            debugging("message_sails: Failed to send to all {$total_devices} devices.", DEBUG_DEVELOPER);
            return false;
        }

        debugging("message_sails: Push notification sent to {$success_count}/{$total_devices} devices.", DEBUG_DEVELOPER);
        return true;
    }

    /**
     * Return a short string to describe the processor in the admin UI.
     *
     * @return string
     */
    public function config_form($preferences)
    {
        return get_string('pluginname', self::COMPONENT);
    }

    /**
     * Process the submitted preferences form.
     *
     * @param object $form
     * @param array  $preferences
     */
    public function process_form($form, &$preferences)
    {
        // Placeholder — per-message preferences not yet implemented.
    }

    /**
     * Load user preference data.
     *
     * @param array $preferences
     * @param int   $userid
     */
    public function load_data(&$preferences, $userid)
    {
        // Placeholder — per-user data not yet implemented.
    }

    /**
     * Ensure the Google API PHP Client library is loaded.
     *
     * In Moodle 5.1+, vendor/ sits outside public/. We load via $CFG->dirroot.
     */
    private function ensure_google_sdk_loaded()
    {
        if (class_exists(\Google\Client::class)) {
            return;
        }

        global $CFG;

        // Moodle 5.1: vendor/ is at repository root, one level above public/.
        $autoloader = dirname($CFG->dirroot) . '/vendor/autoload.php';

        if (!file_exists($autoloader)) {
            throw new \Exception('Google SDK autoloader not found at: ' . $autoloader);
        }

        require_once($autoloader);

        if (!class_exists(\Google\Client::class)) {
            throw new \Exception('Google\Client class not available after loading autoloader.');
        }
    }
}
