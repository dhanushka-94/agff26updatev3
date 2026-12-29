@extends('layouts.app')
@section('title', $contact->fullName)
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $contact->fullName }}</h1>
        <div class="page-kicker">ID {{ $contact->id }} · Order {{ $contact->display_index ?: '—' }} · {{ $contact->titleRef?->display_index ? $contact->titleRef->display_index.'. ' : '' }}{{ $contact->titleRef?->name }} {{ $contact->designationRef?->display_index ? $contact->designationRef->display_index.'. ' : '' }}{{ $contact->designationRef?->name ?: $contact->designation }}</div>
    </div>
    <div class="page-actions">
        <a class="btn btn-outline-secondary" href="{{ route('contacts.index') }}">Back</a>
        @canperm('contacts.edit')<a class="btn btn-outline-success" href="{{ route('contacts.edit', $contact) }}">Edit</a>@endcanperm
        @canperm('contacts.delete')
            <form method="POST" action="{{ route('contacts.destroy', $contact) }}" data-confirm="Delete this contact?">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger">Delete</button>
            </form>
        @endcanperm
    </div>
</div>
<div class="card p-3">
    <div class="detail-grid">
        <div class="detail-item"><div class="k">Contact ID</div><div class="v">{{ $contact->id }}</div></div>
        <div class="detail-item"><div class="k">Display order</div><div class="v">{{ $contact->display_index ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Department</div><div class="v">{{ $contact->departmentRef?->display_index ? $contact->departmentRef->display_index.'. ' : '' }}{{ $contact->departmentRef?->name ?: $contact->department ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Institute</div><div class="v">{{ $contact->instituteRef?->display_index ? $contact->instituteRef->display_index.'. ' : '' }}{{ $contact->instituteRef?->name ?: $contact->institute ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Station</div><div class="v">{{ $contact->regionalStation?->display_index ? $contact->regionalStation->display_index.'. ' : '' }}{{ $contact->regionalStation?->name ?: $contact->regional_sub_station ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Unit</div><div class="v">{{ $contact->unitRef?->display_index ? $contact->unitRef->display_index.'. ' : '' }}{{ $contact->unitRef?->name ?: $contact->unit ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Type / Status</div><div class="v">{{ $contact->contactTypeRef?->name ?: $contact->contactType ?: '—' }} · {{ $contact->contactStatusRef?->name ?: $contact->contactStatus ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Mobile</div><div class="v">{{ $contact->mobileNo1 ?: '—' }} {{ $contact->mobileNo2 }}</div></div>
        <div class="detail-item"><div class="k">WhatsApp</div><div class="v">{{ $contact->whatsAppNo ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Office</div><div class="v">{{ $contact->officeNo1 ?: '—' }} {{ $contact->officeNo2 }}</div></div>
        <div class="detail-item"><div class="k">Fax</div><div class="v">{{ $contact->faxNo1 ?: '—' }} {{ $contact->faxNo2 }}</div></div>
        <div class="detail-item"><div class="k">Personal email</div><div class="v">{{ $contact->personalEmail ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Official email</div><div class="v">{{ $contact->officialEmail ?: '—' }}</div></div>
        <div class="detail-item detail-span"><div class="k">Address</div><div class="v">{{ $contact->address ?: '—' }}</div></div>
        <div class="detail-item detail-span"><div class="k">Description</div><div class="v">{{ $contact->description ?: '—' }}</div></div>
        <div class="detail-item"><div class="k">Created</div><div class="v">{{ lk_datetime($contact->created_at) }}</div></div>
    </div>
</div>
@endsection
