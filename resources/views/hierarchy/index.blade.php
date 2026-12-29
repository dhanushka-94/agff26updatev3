@extends('layouts.app')
@section('title', 'Hierarchy')
@section('content')
<div class="page-head">
    <div>
        <h1>Hierarchy</h1>
        <div class="page-kicker">{{ number_format($payload['stats']['contacts']) }} contacts · {{ $payload['stats']['departments'] }} departments. Expand a branch, then drag handles to reorder. Contacts can be dropped into another unit.</div>
    </div>
</div>
<div class="card p-3 mb-3">
    <input class="form-control" id="treeSearch" placeholder="Search department, institute, station, unit, or contact">
</div>
<div class="tree-panel" id="treeRoot" data-hierarchy>
<div id="hierarchyPage" hidden data-can-edit-refs="{{ $canEdit ? '1' : '0' }}" data-can-edit-contacts="{{ $canReorderContacts ? '1' : '0' }}" data-dnd-url="{{ route('hierarchy.dnd') }}"></div>
    <ul class="tree-list sortable-level" data-type="department">
        @foreach($payload['tree'] as $dept)
            <li class="tree-item open" data-id="{{ $dept['ref_id'] ?: '' }}" data-label="{{ strtolower($dept['name']) }}">
                <div class="tree-row">
                    @if($canEdit && $dept['ref_id'])<span class="drag-handle"><i class="bi bi-grip-vertical"></i></span>@endif
                    <button class="tree-toggle" type="button" data-toggle-node><i class="bi bi-chevron-down"></i></button>
                    <strong>{{ $dept['display_index'] ? $dept['display_index'].'. ' : '' }}{{ $dept['name'] }}</strong>
                    <span class="text-muted">{{ $dept['count'] }}</span>
                    @if($canEdit && $dept['ref_id'])
                        <form class="tree-rename" method="POST" action="{{ route('hierarchy.rename') }}">@csrf<input type="hidden" name="type" value="department"><input type="hidden" name="id" value="{{ $dept['ref_id'] }}"><input class="form-control form-control-sm" name="name" value="{{ $dept['name'] }}" maxlength="255"><button class="btn btn-sm btn-outline-success">Rename</button></form>
                    @endif
                </div>
                <ul class="tree-list tree-children sortable-level" data-type="institute">
                    @foreach($dept['children'] as $inst)
                        <li class="tree-item" data-id="{{ $inst['ref_id'] ?: '' }}" data-label="{{ strtolower($inst['name']) }}">
                            <div class="tree-row">
                                @if($canEdit && $inst['ref_id'])<span class="drag-handle"><i class="bi bi-grip-vertical"></i></span>@endif
                                <button class="tree-toggle" type="button" data-toggle-node><i class="bi bi-chevron-right"></i></button>
                                <span class="fw-semibold">{{ $inst['display_index'] ? $inst['display_index'].'. ' : '' }}{{ $inst['name'] }}</span>
                                <span class="text-muted">({{ $inst['count'] }})</span>
                                @if($canEdit && $inst['ref_id'])
                                    <form class="tree-rename" method="POST" action="{{ route('hierarchy.rename') }}">@csrf<input type="hidden" name="type" value="institute"><input type="hidden" name="id" value="{{ $inst['ref_id'] }}"><input class="form-control form-control-sm" name="name" value="{{ $inst['name'] }}" maxlength="255"><button class="btn btn-sm btn-outline-success">Rename</button></form>
                                @endif
                            </div>
                            <ul class="tree-list tree-children sortable-level" data-type="station">
                                @foreach($inst['children'] as $station)
                                    <li class="tree-item" data-id="{{ $station['ref_id'] ?: '' }}" data-label="{{ strtolower($station['name']) }}">
                                        <div class="tree-row">
                                            @if($canEdit && $station['ref_id'])<span class="drag-handle"><i class="bi bi-grip-vertical"></i></span>@endif
                                            <button class="tree-toggle" type="button" data-toggle-node><i class="bi bi-chevron-right"></i></button>
                                            <span>{{ $station['display_index'] ? $station['display_index'].'. ' : '' }}{{ $station['name'] }}</span>
                                            <span class="text-muted">({{ $station['count'] }})</span>
                                        </div>
                                        <ul class="tree-list tree-children sortable-level" data-type="unit">
                                            @foreach($station['children'] as $unit)
                                                <li class="tree-item" data-id="{{ $unit['ref_id'] ?: '' }}" data-label="{{ strtolower($unit['name']) }}">
                                                    <div class="tree-row">
                                                        @if($canEdit && $unit['ref_id'])<span class="drag-handle"><i class="bi bi-grip-vertical"></i></span>@endif
                                                        <button class="tree-toggle" type="button" data-toggle-node><i class="bi bi-chevron-right"></i></button>
                                                        <span class="small fw-semibold">{{ $unit['display_index'] ? $unit['display_index'].'. ' : '' }}{{ $unit['name'] }}</span>
                                                        <span class="text-muted">({{ $unit['count'] }})</span>
                                                    </div>
                                                    <ul class="contact-list tree-children sortable-contacts"
                                                        data-department-id="{{ $dept['ref_id'] }}"
                                                        data-institute-id="{{ $inst['ref_id'] }}"
                                                        data-station-id="{{ $station['ref_id'] }}"
                                                        data-unit-id="{{ $unit['ref_id'] }}">
                                                        @foreach($unit['contacts'] as $person)
                                                            <li class="contact-row" data-id="{{ $person['id'] }}" data-label="{{ strtolower($person['name'].' '.$person['designation']) }}">
                                                                @if($canReorderContacts)<span class="drag-handle"><i class="bi bi-grip-vertical"></i></span>@endif
                                                                <span class="order-pill">{{ $person['display_index'] ?: '—' }}</span>
                                                                <a href="{{ route('contacts.show', $person['id']) }}">{{ $person['name'] }}</a>
                                                                <span class="id-pill">{{ $person['id'] }}</span>
                                                                <span class="text-muted small">{{ $person['designation'] }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            </li>
        @endforeach
    </ul>
</div>
@endsection
@push('scripts')
<script src="{{ asset('assets/js/hierarchy.js') }}"></script>
@endpush
