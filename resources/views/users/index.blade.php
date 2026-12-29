@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="page-head">
    <div>
        <h1>Users</h1>
        <div class="page-kicker">Passwords need at least 10 characters, with letters and numbers.</div>
    </div>
</div>
<form class="card p-3 mb-3" method="POST" action="{{ route('users.store') }}">
    @csrf
    <div class="panel-title">Add user</div>
    <div class="row g-2">
        <div class="col-12 col-md-4"><label class="form-label">Username</label><input class="form-control" name="username" maxlength="50" required></div>
        <div class="col-12 col-md-4"><label class="form-label">Full name</label><input class="form-control" name="full_name" maxlength="100"></div>
        <div class="col-12 col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" maxlength="100"></div>
        <div class="col-12 col-sm-6 col-md-3"><label class="form-label">Role</label><select class="form-select" name="role">@foreach($roles as $key => $meta)<option value="{{ $key }}">{{ $meta['label'] }}</option>@endforeach</select></div>
        <div class="col-12 col-sm-6 col-md-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
        <div class="col-12 col-sm-6 col-md-3"><label class="form-label">Confirm</label><input class="form-control" type="password" name="password_confirmation" required></div>
        <div class="col-12 col-sm-6 col-md-3 d-flex align-items-end"><button class="btn btn-success w-100">Add user</button></div>
        <input type="hidden" name="status" value="active">
    </div>
</form>
<div class="card">
    @foreach($users as $user)
        <div class="user-card">
            <div class="user-card-head mb-2">
                <div>
                    <strong>{{ $user->full_name ?: $user->username }}</strong>
                    <div class="small text-muted">{{ $user->username }} · {{ $user->email ?: 'No email' }}</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="role-pill">{{ $user->roleLabel() }}</span>
                    <span class="status-pill {{ $user->status === 'active' ? 'active' : 'inactive' }}">{{ $user->status }}</span>
                </div>
            </div>
            <form class="row g-2" method="POST" action="{{ route('users.update', $user) }}">
                @csrf @method('PUT')
                <div class="col-12 col-md-3"><input class="form-control form-control-sm" name="username" value="{{ $user->username }}" maxlength="50" required></div>
                <div class="col-12 col-md-3"><input class="form-control form-control-sm" name="full_name" value="{{ $user->full_name }}" maxlength="100"></div>
                <div class="col-12 col-md-3"><input class="form-control form-control-sm" type="email" name="email" value="{{ $user->email }}" maxlength="100"></div>
                <div class="col-12 col-md-3"><select class="form-select form-select-sm" name="role">@foreach($roles as $key => $meta)<option value="{{ $key }}" @selected($user->normalizedRole()===$key)>{{ $meta['label'] }}</option>@endforeach</select></div>
                <div class="col-12 col-sm-6 col-md-3"><select class="form-select form-select-sm" name="status"><option value="active" @selected($user->status==='active')>Active</option><option value="inactive" @selected($user->status==='inactive')>Inactive</option></select></div>
                <div class="col-12 col-sm-6 col-md-3"><input class="form-control form-control-sm" type="password" name="password" placeholder="New password"></div>
                <div class="col-12 col-sm-6 col-md-3"><input class="form-control form-control-sm" type="password" name="password_confirmation" placeholder="Confirm"></div>
                <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
                    <button class="btn btn-sm btn-outline-success">Save</button>
                </div>
            </form>
            @if($user->id !== auth()->id())
            <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Delete this user?">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger mt-2">Delete</button>
            </form>
            @endif
        </div>
    @endforeach
</div>
@endsection
