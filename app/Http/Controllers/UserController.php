<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Access;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'users' => User::query()->orderBy('username')->get(),
            'roles' => Access::assignableRoles(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $user = User::query()->create($data);
        ActivityLogger::log('create', 'user', $user->id, ['username' => $user->username, 'role' => $user->role]);
        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, false, $user);
        if ($user->id === $request->user()->id && Access::normalize($data['role']) !== 'admin') {
            return back()->withErrors(['role' => 'You cannot remove Administrator access from your own account.']);
        }
        if ($user->id === $request->user()->id && $data['status'] === 'inactive') {
            return back()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }
        if ($user->normalizedRole() === 'admin' && (Access::normalize($data['role']) !== 'admin' || $data['status'] === 'inactive')) {
            $otherAdmins = User::query()->where('id', '!=', $user->id)->where('role', 'admin')->where('status', '!=', 'inactive')->count();
            if ($otherAdmins < 1) {
                return back()->withErrors(['role' => 'The last administrator account must stay active.']);
            }
        }
        if (($data['password'] ?? '') === '') {
            unset($data['password']);
        }
        $user->fill($data)->save();
        ActivityLogger::log('update', 'user', $user->id, ['username' => $user->username, 'role' => $user->role, 'status' => $user->status]);
        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['username' => 'You cannot delete your own account.']);
        }
        if ($user->normalizedRole() === 'admin' && User::query()->whereIn('role', ['admin'])->where('status', '!=', 'inactive')->count() <= 1) {
            return back()->withErrors(['username' => 'The last administrator account cannot be deleted.']);
        }
        $id = $user->id;
        $username = $user->username;
        $user->delete();
        ActivityLogger::log('delete', 'user', $id, ['username' => $username]);
        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    private function validated(Request $request, bool $creating, ?User $user = null): array
    {
        $rules = [
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,50}$/', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:100'],
            'full_name' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in(array_keys(Access::assignableRoles()))],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
        if ($creating) {
            $rules['password'] = ['required', 'string', 'confirmed', function ($attr, $value, $fail) {
                if (!Access::passwordMeetsPolicy($value)) {
                    $fail('Password must be at least 10 characters and include letters and numbers.');
                }
            }];
        } else {
            $rules['password'] = ['nullable', 'string', 'confirmed', function ($attr, $value, $fail) {
                if ($value !== null && $value !== '' && !Access::passwordMeetsPolicy($value)) {
                    $fail('Password must be at least 10 characters and include letters and numbers.');
                }
            }];
        }
        return $request->validate($rules);
    }
}
