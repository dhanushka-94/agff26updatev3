<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class ReferenceCatalog
{
    public static function tables(): array
    {
        return config('agristaff.reference_tables');
    }

    public static function isValid(string $table): bool
    {
        return isset(self::tables()[$table]);
    }

    public static function meta(string $table): array
    {
        return self::tables()[$table];
    }

    public static function model(string $table): string
    {
        return self::meta($table)['model'];
    }

    public static function label(string $table): string
    {
        return self::meta($table)['label'] ?? ucfirst(str_replace('_', ' ', $table));
    }

    public static function nameMax(string $table): int
    {
        return match ($table) {
            'titles' => 50,
            'contact_types', 'contact_statuses' => 100,
            default => 255,
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::tables() as $table => $meta) {
            $out[$table] = $meta['model']::query()
                ->orderByRaw('display_index IS NULL, display_index')
                ->orderBy('name')
                ->get(['id', 'name', 'display_index']);
        }
        return $out;
    }

    public static function getOrCreate(string $table, ?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $model = self::model($table);
        $existing = $model::query()->where('name', $name)->first();
        if ($existing) {
            return (int) $existing->id;
        }
        $max = (int) $model::query()->max('display_index');
        $created = $model::query()->create([
            'name' => $name,
            'display_index' => $max + 1,
        ]);
        return (int) $created->id;
    }

    public static function nameFor(?string $table, mixed $id): string
    {
        $id = ApiResponse::intOrNull($id);
        if (!$table || !$id) {
            return '';
        }
        $model = self::model($table);
        return (string) ($model::query()->where('id', $id)->value('name') ?? '');
    }

    public static function usageCount(string $table, int $id): int
    {
        $fk = self::meta($table)['fk'];
        return (int) DB::table('contacts')->where($fk, $id)->count();
    }

    public static function syncDenorm(string $table, int $id, string $name): int
    {
        $meta = self::meta($table);
        return DB::table('contacts')->where($meta['fk'], $id)->update([$meta['text'] => $name]);
    }
}
