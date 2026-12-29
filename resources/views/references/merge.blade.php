@extends('layouts.app')
@section('title', 'Merge references')
@section('content')
<div class="page-head">
    <div>
        <h1>Merge duplicate references</h1>
        <div class="page-kicker">The source item is removed and its contacts move to the target.</div>
    </div>
</div>
<div class="ref-tabs mb-3">
    @foreach($tables as $key => $meta)
        <a class="btn btn-sm {{ $table === $key ? 'btn-success' : 'btn-outline-success' }}" href="{{ route('references.merge', ['table' => $key]) }}">{{ $meta['label'] }}</a>
    @endforeach
</div>
<form class="card p-3 mb-3" method="POST" action="{{ route('references.merge.store') }}" data-confirm="Merge these two items? This cannot be undone.">
    @csrf
    <input type="hidden" name="table" value="{{ $table }}">
    <div class="row g-2">
        <div class="col-12 col-lg-5">
            <label class="form-label">Source (will be removed)</label>
            <select class="form-select" name="source_id" required>
                <option value="">Select</option>
                @foreach($items as $item)<option value="{{ $item->id }}">{{ $item->display_index ? $item->display_index.'. ' : '' }}{{ $item->name }} ({{ $item->usage_count }})</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-lg-5">
            <label class="form-label">Target (will be kept)</label>
            <select class="form-select" name="target_id" required>
                <option value="">Select</option>
                @foreach($items as $item)<option value="{{ $item->id }}">{{ $item->display_index ? $item->display_index.'. ' : '' }}{{ $item->name }} ({{ $item->usage_count }})</option>@endforeach
            </select>
        </div>
        <div class="col-12 col-lg-2 d-flex align-items-end"><button class="btn btn-success w-100">Merge</button></div>
    </div>
</form>
<div class="card p-3">
    <h2 class="h6">Similar names</h2>
    @forelse($suggestions as $pair)
        <div class="merge-pair border-bottom py-2">
            <span>{{ $pair['source']->name }} → {{ $pair['target']->name }} ({{ $pair['pct'] }}%)</span>
            <form method="POST" action="{{ route('references.merge.store') }}" data-confirm="Merge these similar names?">
                @csrf
                <input type="hidden" name="table" value="{{ $table }}">
                <input type="hidden" name="source_id" value="{{ $pair['source']->id }}">
                <input type="hidden" name="target_id" value="{{ $pair['target']->id }}">
                <button class="btn btn-sm btn-outline-success">Merge</button>
            </form>
        </div>
    @empty
        <div class="text-muted">No close matches found.</div>
    @endforelse
</div>
@endsection
