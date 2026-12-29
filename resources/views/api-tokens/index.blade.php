@extends('layouts.app')
@section('title', 'API tokens')
@section('content')
<div class="page-head">
    <div>
        <h1>API tokens</h1>
        <div class="page-kicker">Mobile tokens are read-only. Disable, expire, or rotate a token if a build is leaked.</div>
    </div>
</div>
@if($freshToken)
<div class="alert alert-warning">
    <div class="fw-semibold mb-1">Copy this token now. It will not be shown again.</div>
    <code class="user-select-all">{{ $freshToken }}</code>
</div>
@endif
<form class="card p-3 mb-3" method="POST" action="{{ route('api-tokens.store') }}">
    @csrf
    <div class="panel-title">Create read-only token</div>
    <div class="row g-2">
        <div class="col-12 col-md-5"><label class="form-label">Name</label><input class="form-control" name="name" maxlength="100" placeholder="Mobile app" required></div>
        <div class="col-12 col-md-4"><label class="form-label">Expires at</label><input class="form-control" type="datetime-local" name="expires_at"></div>
        <div class="col-12 col-md-3 d-flex align-items-end"><button class="btn btn-success w-100">Create token</button></div>
    </div>
</form>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Hint</th>
                    <th>Status</th>
                    <th>Expires</th>
                    <th>Last used</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($tokens as $token)
                <tr>
                    <td colspan="6" class="p-3">
                        <form class="row g-2 align-items-end" method="POST" action="{{ route('api-tokens.update', $token) }}">
                            @csrf @method('PUT')
                            <div class="col-12 col-md-3"><label class="form-label">Name</label><input class="form-control form-control-sm" name="name" value="{{ $token->name }}" maxlength="100" required></div>
                            <div class="col-6 col-md-1"><label class="form-label">Hint</label><div class="form-control form-control-sm bg-light">…{{ $token->token_hint }}</div></div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">Status</label>
                                <select class="form-select form-select-sm" name="is_active">
                                    <option value="1" @selected($token->is_active)>Active</option>
                                    <option value="0" @selected(!$token->is_active)>Disabled</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2"><label class="form-label">Expires</label><input class="form-control form-control-sm" type="datetime-local" name="expires_at" value="{{ $token->expires_at ? $token->expires_at->timezone(config('app.timezone'))->format('Y-m-d\\TH:i') : '' }}"></div>
                            <div class="col-12 col-md-2"><label class="form-label">Last used</label><div class="small pt-1">{{ lk_datetime($token->last_used_at) }}</div></div>
                            <div class="col-12 col-md-2 d-flex gap-2">
                                <button class="btn btn-sm btn-outline-success">Save</button>
                            </div>
                        </form>
                        <form class="mt-2" method="POST" action="{{ route('api-tokens.rotate', $token) }}" data-confirm="Rotate this token? The current mobile token will stop working.">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger">Rotate token</button>
                            <span class="small text-muted ms-2">{{ $token->statusLabel() }} · read-only</span>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td><div class="empty-state">No API tokens yet.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
