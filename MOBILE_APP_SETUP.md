# Moodle Helpdesk + SAILS Push Setup Guide

## Plugin Installation

After pulling these changes, run Moodle upgrade:

```bash
cd /path/to/moodle
php admin/cli/upgrade.php
```

This will:
1. Create tables: `mdl_local_helpdesk_tickets`, `mdl_local_helpdesk_chats`, `mdl_local_helpdesk_chat_messages`
2. Register capabilities in `mdl_capabilities`
3. Register web service functions in `mdl_external_functions`
4. Link functions to `SAILS_Mobile_Service` in `mdl_external_services_functions`

## Web Service Setup (Required)

### 1. Create External Service
Site admin → **Server → Web services → Manage external services**
- Add service: `SAILS_Mobile_Service`
- Enable: ✓ Enabled
- Authorised users: Add mobile app users

### 2. Enable Functions
The 10 helpdesk functions are pre-registered in `db/services.php`:
```
local_helpdesk_create_ticket
local_helpdesk_get_tickets
local_helpdesk_get_ticket_details
local_helpdesk_open_chat
local_helpdesk_send_message
local_helpdesk_get_messages
local_helpdesk_get_unread_count
local_helpdesk_change_ticket_status
local_helpdesk_close_chat
local_helpdesk_submit_feedback
```

### 3. Create User Tokens
Site admin → **Server → Web services → Manage tokens**
- Create token for each mobile user
- Service: `SAILS_Mobile_Service`
- IP restriction: optional

## Push Notifications (SAILS Plugin)

### 1. Firebase Setup
1. Create Firebase project at console.firebase.google.com
2. Add Android app: package `com.sails.moodleapp`
3. Download `google-services.json` → place at `$CFG->dataroot/message_sails/moodle-sails-firebase-adminsdk.json`

### 2. Service Account Key
Firebase Console → Project Settings → Service Accounts → Generate New Private Key
- Save as `$CFG->dataroot/message_sails/moodle-sails-firebase-adminsdk.json`
- **Never commit this file** (added to .gitignore)

### 3. Enable Push Output
Site admin → **Server → Notifications → Outputs → Manage message outputs**
- Enable "SAILS Push"
- Configure if needed

### 4. Test Push
```bash
php public/message/output/sails/test_push.php
```
Check log: `$CFG->dataroot/message_sails/push_log.txt`

## Mobile App API Contract (v2026030111)

### HelpdeskTicket Type
```typescript
interface HelpdeskTicket {
  id: number;
  subject: string;
  description: string;
  status: 'open' | 'inprogress' | 'resolved' | 'closed';
  priority: 'low' | 'medium' | 'high' | 'urgent';
  userid: number;
  assignedto?: number | null;
  timecreated: number;        // Unix timestamp
  timemodified?: number;      // Unix timestamp
  chatstatus?: 'open' | null; // 'open' if chat active
}
```

### Key Endpoints
| Method | Params | Returns |
|---|---|---|
| `createTicket(subject, description, priority)` | string, string, string | `{ticketid: int}` |
| `getTickets()` | — | `{tickets: HelpdeskTicket[], issupport: bool}` |
| `getTicketDetails(ticketid)` | int | `HelpdeskTicket` + messages |
| `openChat(ticketid)` | int | `{chatid: int, status: 'open'}` |
| `sendMessage(chatid, message)` | int, string | `{id: int, timecreated: int}` |
| `getMessages(chatid, since)` | int, int | `Message[]` |
| `changeTicketStatus(ticketid, status)` | int, string | `bool` |
| `closeChat(chatid)` | int | `bool` |
| `submitFeedback(chatid, rating, comment)` | int, int, string | `bool` |

## Permissions Summary

| Capability | Archetypes | Purpose |
|---|---|---|
| `local/helpdesk:submitticket` | user, student, teacher, editingteacher, manager | Create tickets |
| `local/helpdesk:viewowntickets` | All | View own tickets |
| `local/helpdesk:viewalltickets` | manager | Staff view all |
| `local/helpdesk:managetickets` | manager | Resolve/close tickets |
| `local/helpdesk:openchat` | manager | Start/join chat |
| `local/helpdesk:viewlog` | manager | Audit log |

## Composer Dependencies

Added to `composer.json`:
```json
"firebase/php-jwt": "^7.0",
"google/apiclient": "^2.19"
```

Run after pulling:
```bash
composer update --no-dev
```

## Version Info

- **Helpdesk**: 2026030111 (release 1.0.3)
- **SAILS Push**: Check `public/message/output/sails/version.php`

## Debug Files

- Push log: `$CFG->dataroot/message_sails/push_log.txt`
- FCM service account: `$CFG->dataroot/message_sails/moodle-sails-firebase-adminsdk.json` (gitignored)