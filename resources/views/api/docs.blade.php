@extends('layouts.app')
@section('title', 'API documentation')
@section('content')
<div class="page-head">
    <div>
        <h1>API documentation</h1>
        <div class="page-kicker">Mobile tokens are read-only. Send the API token in a header. Query-string tokens are rejected. Reference writes need an admin login.</div>
    </div>
</div>
<div class="card p-3 mb-3">
    <h2 class="h6">Base URL</h2>
    <pre class="docs mb-3">{{ $baseUrl }}</pre>
    <h2 class="h6">Authentication</h2>
    <pre class="docs">X-Api-Token: YOUR_API_TOKEN
Authorization: Bearer YOUR_API_TOKEN</pre>
    <p class="mb-0 text-muted">The mobile API token can only read contacts, references, and versions. Create, update, and delete on references need an admin login and CSRF token. Tokens can be disabled, expired, or rotated from API tokens. Rate limit: 100 requests per 60 seconds per IP and per token. Failed tokens: 20 attempts per 15 minutes. All API timestamps use Sri Lanka time (Asia/Colombo).</p>
</div>

<div class="card p-3 mb-3">
    <div class="d-flex align-items-center gap-2 mb-2"><span class="method method-get">GET</span><code>/api/contacts.php</code></div>
    <p>Read-only contact directory used by the mobile app. POST, PUT, and DELETE return 405.</p>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Parameter</th><th>Notes</th></tr></thead>
            <tbody>
                <tr><td>page</td><td>Default 1</td></tr>
                <tr><td>per_page</td><td>Default 50, maximum 100</td></tr>
                <tr><td>search</td><td>Name, office, phone, or email</td></tr>
                <tr><td>sort_by</td><td>id, fullName, title, designation, department, institute, regional_station, unit, created_at</td></tr>
                <tr><td>sort_order</td><td>ASC or DESC</td></tr>
            </tbody>
        </table>
    </div>
    <pre class="docs">GET {{ $baseUrl }}/contacts.php?page=1&amp;per_page=50
X-Api-Token: YOUR_API_TOKEN</pre>
    <pre class="docs">{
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
  "meta": { "total": 3694, "page": 1, "per_page": 50, "total_pages": 74 }
}</pre>
</div>

<div class="card p-3 mb-3">
    <div class="d-flex align-items-center gap-2 mb-2"><span class="method method-get">GET</span><code>/api/references.php</code></div>
    <p>Without <code>table</code>, returns table names and counts. With <code>table</code>, returns items. Allowed tables: titles, designations, departments, institutes, regional_stations, units, contact_types, contact_statuses.</p>
    <pre class="docs">GET {{ $baseUrl }}/references.php
GET {{ $baseUrl }}/references.php?table=titles
GET {{ $baseUrl }}/references.php?table=departments&amp;sort_by=display_index</pre>
    <div class="d-flex flex-wrap gap-2 mb-2">
        <span class="method method-post">POST</span>
        <span class="method method-put">PUT</span>
        <span class="method method-delete">DELETE</span>
        <code>/api/references.php?table=titles</code>
    </div>
    <p>GET works with the mobile token. POST, PUT, and DELETE need an admin login and CSRF token. A mobile token returns 403. POST/PUT body: <code>{"name":"New title"}</code>. PUT and DELETE also need <code>id</code>. Delete is blocked while contacts still use the item. Names cannot exceed the table length (titles 50, types/statuses 100, others 255).</p>
</div>

<div class="card p-3 mb-3">
    <div class="d-flex align-items-center gap-2 mb-2"><span class="method method-get">GET</span><code>/api/versions.php</code></div>
    <p>List snapshots or fetch one with <code>id</code>. Optional filters: <code>type</code> (full, contacts, references), <code>status</code> (completed, in_progress, failed), <code>page</code>, <code>limit</code> (max 100).</p>
    <pre class="docs">GET {{ $baseUrl }}/versions.php?page=1&amp;limit=20
GET {{ $baseUrl }}/versions.php?id=21</pre>
</div>

<div class="card p-3 mb-3">
    <h2 class="h6">Status codes</h2>
    <ul class="mb-0">
        <li>200 / 201 success</li>
        <li>400 invalid table, missing name, or invalid id</li>
        <li>401 missing, invalid, expired, or disabled token</li>
        <li>403 token write attempt, session user lacks permission, or CSRF failed</li>
        <li>404 unknown API path or missing snapshot</li>
        <li>405 method not allowed</li>
        <li>429 rate limited</li>
    </ul>
</div>

<div class="card p-3 copy-docs-card">
    <div class="copy-docs-head">
        <div>
            <h2 class="h6 mb-1">Full API documentation</h2>
            <p class="text-muted small mb-0">Copy-and-paste version of the complete API document.</p>
        </div>
        <button class="btn btn-success" type="button" data-copy-docs>Copy documentation</button>
    </div>
    <textarea class="form-control copy-docs-box" id="apiCopyDocs" readonly rows="22">{{ $copyPasteDoc }}</textarea>
    <div class="small text-muted mt-2" data-copy-status hidden>Copied to clipboard.</div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('assets/js/api-docs.js') }}"></script>
@endpush
