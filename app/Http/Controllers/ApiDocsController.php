<?php

namespace App\Http\Controllers;

class ApiDocsController extends Controller
{
    public function __invoke()
    {
        $baseUrl = rtrim((string) config('app.url'), '/').'/api';

        return view('api.docs', [
            'baseUrl' => $baseUrl,
            'copyPasteDoc' => $this->copyPasteDocument($baseUrl),
        ]);
    }

    private function copyPasteDocument(string $baseUrl): string
    {
        return <<<DOC
AGRI STAFF BULK DATA FEEDER
MOBILE API DOCUMENTATION
Copy-and-paste version

============================================================
1. OVERVIEW
============================================================
This API is used by the Agri Staff mobile app.
Keep the same endpoint URLs and JSON shape as the previous PHP system.

Base URL:
{$baseUrl}

Mobile endpoints (read-only token):
- GET    {$baseUrl}/contacts.php
- GET    {$baseUrl}/references.php
- GET    {$baseUrl}/versions.php

Admin-only reference writes (login + CSRF, not the mobile token):
- POST   {$baseUrl}/references.php
- PUT    {$baseUrl}/references.php
- DELETE {$baseUrl}/references.php

Contacts and versions are read-only.
POST, PUT, PATCH, and DELETE on contacts.php or versions.php return 405.
PATCH on references.php returns 405.
A mobile API token cannot create, update, or delete references. That returns 403.

Timezone: Asia/Colombo (Sri Lanka)
Date display: DD/MM/YYYY, h:mm AM/PM
API timestamps: YYYY-MM-DD HH:MM:SS in Sri Lanka time
Response format: JSON
Envelope:
{
  "status": "success" | "error",
  "timestamp": "YYYY-MM-DD HH:MM:SS",
  "data": {},
  "meta": {},
  "message": "optional success message"
}

============================================================
2. AUTHENTICATION
============================================================
Send the API token in a header. Do not put the token in the query string.
The mobile API token is read-only. It can call GET and HEAD only.

Header option 1:
X-Api-Token: YOUR_API_TOKEN

Header option 2:
Authorization: Bearer YOUR_API_TOKEN

Rejected:
GET {$baseUrl}/contacts.php?token=YOUR_API_TOKEN
This returns 401. Query-string tokens are not accepted.

POST, PUT, or DELETE with the mobile token:
This returns 403. The token is read-only.

Logged-in admin browser sessions can also call GET endpoints.
Reference writes need an admin login with references.edit and a CSRF token.
Mobile apps should use the API token header for reads only.

Tokens can be disabled, expired, or rotated from the admin API tokens page.
An expired or disabled token returns 401.

Rate limits:
- 100 requests per 60 seconds per IP
- 100 requests per 60 seconds per token
- 20 failed token attempts per 15 minutes per IP

============================================================
3. CONTACTS
============================================================
GET {$baseUrl}/contacts.php

Read-only contact directory for the mobile app.

Query parameters:
- page         Default 1
- per_page     Default 50, maximum 100
- search       Name, office, phone, or email
- sort_by      id, fullName, title, designation, department, institute, regional_station, unit, created_at
- sort_order   ASC or DESC

Default sort: id ASC
Contact id is the unique list key.

Example request:
GET {$baseUrl}/contacts.php?page=1&per_page=50
X-Api-Token: YOUR_API_TOKEN

Example success response:
{
  "status": "success",
  "timestamp": "2026-12-29 20:00:00",
  "data": [
    {
      "id": 3,
      "fullName": "Example Officer",
      "title": { "id": 1, "display_id": 1, "name": "Mr." },
      "designation": { "id": 12, "display_id": 8, "name": "Director" },
      "department": { "id": 2, "display_id": 1, "name": "Department of Agriculture" },
      "institute": { "id": 4, "display_id": 2, "name": "HORDI" },
      "regional_station": { "id": 5, "display_id": 1, "name": "Gannoruwa" },
      "regional_sub_station": "Gannoruwa",
      "unit": { "id": 9, "display_id": 3, "name": "Administration" },
      "contact_type": { "id": 1, "display_id": 1, "name": "Staff" },
      "contact_status": { "id": 1, "display_id": 1, "name": "On Duty" },
      "contact_info": {
        "mobile": { "primary": "+94771234567", "secondary": "", "whatsapp": "+94771234567" },
        "office": { "primary": "+94812238810", "secondary": "" },
        "fax": { "primary": "", "secondary": "" },
        "email": { "personal": "", "official": "officer@doa.gov.lk" }
      },
      "address": "",
      "description": "",
      "created_at": "2024-01-01 12:00:00"
    }
  ],
  "meta": {
    "total": 3694,
    "page": 1,
    "per_page": 50,
    "total_pages": 74
  }
}

Notes:
- Nested objects include id, display_id, and name.
- display_id is the display order of that reference item.
- Phone numbers use +94 followed by 9 digits when present.
- HEAD is accepted as GET.
- POST/PUT/PATCH/DELETE return 405.

405 example:
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Method Not Allowed",
  "error": "Only GET requests are supported for contacts"
}

============================================================
4. REFERENCES
============================================================
Allowed tables:
titles, designations, departments, institutes, regional_stations, units, contact_types, contact_statuses

Name length limits:
- titles: 50
- contact_types, contact_statuses: 100
- all other tables: 255

4.1 List tables
GET {$baseUrl}/references.php
X-Api-Token: YOUR_API_TOKEN

Returns each table name, label, and count.

4.2 List items in one table
GET {$baseUrl}/references.php?table=titles
GET {$baseUrl}/references.php?table=departments&sort_by=display_index
GET {$baseUrl}/references.php?table=units&search=library&page=1&per_page=50

Query parameters:
- table        Required for item list, create, update, delete
- id           Optional. Fetch one item
- search       Optional name search
- page         Default 1
- per_page     Default 50, maximum 100
- sort_by      id, name, display_index, created_at
- sort_order   ASC or DESC

Item fields:
- id
- name
- display_index
- created_at / updated_at when present

4.3 Create item
Admin login required. Mobile token returns 403.
POST {$baseUrl}/references.php?table=titles
Cookie session + X-CSRF-Token
Content-Type: application/json

{
  "name": "New title"
}

Success: 201
The new item is added at the end of that table's display order.

4.4 Update item
Admin login required. Mobile token returns 403.
PUT {$baseUrl}/references.php?table=titles
Cookie session + X-CSRF-Token
Content-Type: application/json

{
  "id": 12,
  "name": "Updated title"
}

Success: 200
Updating a name also updates matching contact text fields.

4.5 Delete item
Admin login required. Mobile token returns 403.
DELETE {$baseUrl}/references.php?table=titles&id=12
Cookie session + X-CSRF-Token

Success: 200
Delete is blocked while contacts still use the item.

Common reference errors (400):
- Invalid table name
- Table name is required
- Name is required
- Name is too long
- Duplicate name
- Valid ID is required
- Item not found
- Cannot delete item: it is referenced by N contacts

============================================================
5. VERSIONS
============================================================
GET {$baseUrl}/versions.php

Read-only snapshot list and details.

5.1 List snapshots
GET {$baseUrl}/versions.php?page=1&limit=20
X-Api-Token: YOUR_API_TOKEN

Optional filters:
- type     full, contacts, references
- status   completed, in_progress, failed
- page     Default 1
- limit    Default 20, maximum 100

List meta uses:
{
  "type": "snapshots_list",
  "pagination": {
    "total_items": 8,
    "total_pages": 1,
    "current_page": 1,
    "limit": 20
  }
}

5.2 One snapshot
GET {$baseUrl}/versions.php?id=21
X-Api-Token: YOUR_API_TOKEN

Success meta:
{ "type": "snapshot_details" }

Missing snapshot: 404

Snapshot fields:
- id
- version_name
- version_description
- created_by
- created_at
- snapshot_type
- status
- contacts_count
- references_count
- username

POST/PUT/PATCH/DELETE on versions.php return 405.

============================================================
6. ERROR RESPONSES
============================================================
401 Unauthorized
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Unauthorized: Invalid or missing API credentials",
  "error": "Authentication failed"
}

401 Query-string token
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Unauthorized: query-string tokens are not accepted",
  "error": "Authentication failed"
}

403 Read-only token
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Forbidden: this API token is read-only",
  "error": "Authorization failed"
}

403 Forbidden
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Forbidden: your account cannot use this API action",
  "error": "Authorization failed"
}

404 Not found
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Not found",
  "error": "Request failed"
}

405 Method not allowed
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Method Not Allowed",
  "error": "Unsupported method"
}

429 Rate limited
{
  "status": "error",
  "timestamp": "2026-12-29 20:00:00",
  "message": "Too many API requests. Try again in a minute.",
  "error": "Rate limit exceeded"
}

============================================================
7. STATUS CODES
============================================================
200 / 201  Success
400        Invalid table, missing name, invalid id, or validation error
401        Missing, invalid, expired, or disabled token
403        Token write attempt, session user lacks permission, or CSRF failed
404        Unknown API path or missing snapshot
405        Method not allowed
429        Rate limited

============================================================
8. CURL EXAMPLES
============================================================
curl -H "X-Api-Token: YOUR_API_TOKEN" "{$baseUrl}/contacts.php?page=1&per_page=50"

curl -H "Authorization: Bearer YOUR_API_TOKEN" "{$baseUrl}/references.php"

curl -H "X-Api-Token: YOUR_API_TOKEN" "{$baseUrl}/references.php?table=titles"

# Mobile token POST/PUT/DELETE on references.php returns 403.
# Reference writes need an admin login and CSRF token.

curl -H "X-Api-Token: YOUR_API_TOKEN" "{$baseUrl}/versions.php?page=1&limit=20"

curl -H "X-Api-Token: YOUR_API_TOKEN" "{$baseUrl}/versions.php?id=21"

============================================================
9. MOBILE APP NOTES
============================================================
- Keep using /api/contacts.php, /api/references.php, and /api/versions.php
- Send the token in X-Api-Token or Authorization: Bearer
- Do not send token as ?token=
- The mobile token is read-only. Use GET only
- Contacts are GET only
- Reference create, update, and delete are admin-only
- Use pagination. per_page maximum is 100
- Use contact.id as the unique record key
- Use nested reference display_id when showing directory order
DOC;
    }
}
