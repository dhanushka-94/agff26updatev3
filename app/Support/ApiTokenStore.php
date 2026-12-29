<?php

namespace App\Support;

use App\Models\ApiToken;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Throwable;

class ApiTokenStore
{
    public static function ensureReady(): void
    {
        try {
            if (!Schema::hasTable('api_tokens')) {
                Schema::create('api_tokens', function (Blueprint $table) {
                    $table->increments('id');
                    $table->string('name', 100);
                    $table->string('token_hash', 64)->unique();
                    $table->string('token_hint', 8)->default('');
                    $table->string('ability', 20)->default('read');
                    $table->boolean('is_active')->default(true);
                    $table->timestamp('expires_at')->nullable();
                    $table->timestamp('last_used_at')->nullable();
                    $table->timestamps();
                });
            }

            self::seedCurrentMobileToken();
        } catch (Throwable) {
            // Keep the API usable from the env token if the table cannot be prepared yet.
        }
    }

    public static function authenticate(string $plain): ?ApiToken
    {
        $plain = trim($plain);
        if ($plain === '') {
            return null;
        }

        self::ensureReady();

        try {
            if (Schema::hasTable('api_tokens')) {
                $token = ApiToken::query()->where('token_hash', self::hash($plain))->first();
                if ($token) {
                    return $token->isUsable() ? $token : null;
                }

                if (ApiToken::query()->exists()) {
                    return null;
                }
            }
        } catch (Throwable) {
            // Fall through to the env token if the token table is unavailable.
        }

        $expected = (string) config('agristaff.api_token');
        if ($expected !== '' && hash_equals($expected, $plain)) {
            return new ApiToken([
                'name' => 'Mobile app',
                'ability' => 'read',
                'is_active' => true,
            ]);
        }

        return null;
    }

    public static function touch(ApiToken $token): void
    {
        if (!$token->exists) {
            return;
        }

        $token->forceFill(['last_used_at' => now()])->save();
    }

    public static function issue(string $name, ?string $expiresAt = null): array
    {
        self::ensureReady();
        $plain = bin2hex(random_bytes(32));
        $token = ApiToken::query()->create([
            'name' => $name,
            'token_hash' => self::hash($plain),
            'token_hint' => substr($plain, -4),
            'ability' => 'read',
            'is_active' => true,
            'expires_at' => $expiresAt,
        ]);

        return [$token, $plain];
    }

    public static function rotate(ApiToken $token): string
    {
        $plain = bin2hex(random_bytes(32));
        $token->forceFill([
            'token_hash' => self::hash($plain),
            'token_hint' => substr($plain, -4),
            'is_active' => true,
            'last_used_at' => null,
        ])->save();

        return $plain;
    }

    public static function hash(string $plain): string
    {
        return hash_hmac('sha256', $plain, (string) config('app.key'));
    }

    private static function seedCurrentMobileToken(): void
    {
        $plain = (string) config('agristaff.api_token');
        if ($plain === '' || ApiToken::query()->exists()) {
            return;
        }

        ApiToken::query()->create([
            'name' => 'Mobile app',
            'token_hash' => self::hash($plain),
            'token_hint' => substr($plain, -4),
            'ability' => 'read',
            'is_active' => true,
        ]);
    }
}
