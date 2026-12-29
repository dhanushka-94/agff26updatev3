<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Support\ActivityLogger;
use App\Support\ApiTokenStore;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function index()
    {
        ApiTokenStore::ensureReady();

        return view('api-tokens.index', [
            'tokens' => ApiToken::query()->orderBy('id')->get(),
            'freshToken' => session('fresh_api_token'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'expires_at' => $request->filled('expires_at') ? $request->input('expires_at') : null,
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date'],
        ]);

        [$token, $plain] = ApiTokenStore::issue($data['name'], $data['expires_at'] ?? null);
        ActivityLogger::log('create', 'api_token', $token->id, [
            'name' => $token->name,
            'hint' => $token->token_hint,
        ]);

        return redirect()->route('api-tokens.index')->with('fresh_api_token', $plain)->with('success', 'API token created. Copy it now. It will not be shown again.');
    }

    public function update(Request $request, ApiToken $apiToken)
    {
        $request->merge([
            'expires_at' => $request->filled('expires_at') ? $request->input('expires_at') : null,
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['required', 'in:0,1'],
        ]);

        $apiToken->update([
            'name' => $data['name'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => (bool) $data['is_active'],
        ]);

        ActivityLogger::log('update', 'api_token', $apiToken->id, [
            'name' => $apiToken->name,
            'hint' => $apiToken->token_hint,
            'status' => $apiToken->statusLabel(),
        ]);

        return back()->with('success', 'API token updated.');
    }

    public function rotate(ApiToken $apiToken)
    {
        $plain = ApiTokenStore::rotate($apiToken);
        ActivityLogger::log('update', 'api_token', $apiToken->id, [
            'name' => $apiToken->name,
            'action' => 'rotate',
            'hint' => $apiToken->token_hint,
        ]);

        return redirect()->route('api-tokens.index')->with('fresh_api_token', $plain)->with('success', 'API token rotated. Copy the new token now. The old token no longer works.');
    }
}
