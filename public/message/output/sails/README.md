# Sails Push Notification Plugin for Moodle

A Moodle message output processor that delivers push notifications to mobile devices via **Google Firebase Cloud Messaging (FCM) v1 API**.

## Requirements

- Moodle **5.1+**
- PHP **8.1+**
- Google API PHP Client library (`google/apiclient`) installed via Composer
- Firebase project with a Service Account

## Installation

### 1. Place the plugin

Copy the entire `sails/` folder into your Moodle installation:

```bash
cp -r sails/ /var/www/moodle/public/message/output/sails/
```

### 2. Install dependencies

Ensure the Google SDK is available in the Moodle root vendor directory:

```bash
cd /var/www/moodle
composer require google/apiclient:^2.15
```

### 3. Run Moodle upgrade

Via CLI (recommended):

```bash
cd /var/www/moodle/public
php admin/cli/upgrade.php
```

Or visit **Site Administration → Notifications** in the web UI.

### 4. Configure Firebase credentials

1. Go to **Site Administration → Server → Messaging → Message outputs**
2. Find **Sails Push Notifications** and click **Settings**
3. Paste your Firebase Service Account JSON into the **Firebase Service Account JSON** field
4. Save changes

> You can download the JSON from: Firebase Console → Project Settings → Service Accounts → Generate new private key.

### 5. Enable the processor

In the same messaging outputs page, enable **Sails Push Notifications** for the message types you want (e.g., instant message, forum post).

## File Structure

```
message/output/sails/
├── db/
│   ├── access.php          # Capabilities
│   ├── install.php         # Installation hook
│   ├── upgrade.php         # Upgrade hook
│   └── uninstall.php       # Cleanup hook
├── lang/
│   └── en/
│       └── message_sails.php   # Language strings
├── message_output_sails.php    # Main processor class
└── version.php                   # Plugin metadata
```

## Security Notes

- **Firebase credentials are stored in the Moodle database** (`mdl_config_plugins`), never in the web root.
- The plugin uses `get_config()` to retrieve credentials at runtime.
- Device tokens are read from `mdl_user_devices` (filtered by `appid = 'moodle-sails'`).
- All cURL calls enforce SSL verification.

## Testing

Run the CLI test script from outside the web root:

```bash
cd /var/www/moodle
php tests/message_sails/test_send.php
```

Make sure the target user (default: user ID 2) has a registered device in `mdl_user_devices` with `appid = 'moodle-sails'`.

## Troubleshooting

| Issue | Solution |
|---|---|
| Plugin not appearing | Check folder path is `message/output/sails/` (not `output_sails`). Run `php admin/cli/purge_caches.php`. |
| "Google SDK not found" | Run `composer require google/apiclient` from the Moodle root. |
| "Invalid Firebase JSON" | Re-paste the complete Service Account JSON in plugin settings. |
| "User has no registered device" | Ensure the user has a row in `mdl_user_devices` with `appid = 'moodle-sails'` and a valid `pushid`. |
| HTTP 401 from FCM | The access token expired or the Service Account lacks FCM permissions. Check Firebase Console IAM settings. |
| HTTP 404 from FCM | The FCM token (device token) is invalid or unregistered. The device may need to re-register. |

## License

GNU GPL v3 or later — see Moodle's license.
