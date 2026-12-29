<?php

namespace App\Support;

use App\Models\Contact;
use App\Models\SnapshotContact;
use App\Models\SnapshotReference;
use App\Models\VersionSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SnapshotService
{
    public static function nextVersion(bool $incrementMajor = false): string
    {
        $major = 0;
        $minor = 0;
        foreach (VersionSnapshot::query()->pluck('version_name') as $version) {
            if (preg_match('/(\d+)\.(\d+)/', (string) $version, $matches)) {
                $currentMajor = (int) $matches[1];
                $currentMinor = (int) $matches[2];
                if ($currentMajor > $major || ($currentMajor === $major && $currentMinor > $minor)) {
                    $major = $currentMajor;
                    $minor = $currentMinor;
                }
            }
        }
        if ($major === 0) {
            return 'v1.0';
        }
        if ($incrementMajor) {
            return 'v'.($major + 1).'.0';
        }
        return 'v'.$major.'.'.($minor + 1);
    }

    public static function create(int $userId, string $description = '', bool $incrementMajor = false): VersionSnapshot
    {
        return DB::transaction(function () use ($userId, $description, $incrementMajor) {
            $snapshot = VersionSnapshot::query()->create([
                'version_name' => self::nextVersion($incrementMajor),
                'version_description' => $description,
                'created_by' => $userId,
                'snapshot_type' => 'full',
                'status' => 'in_progress',
                'contacts_count' => 0,
                'references_count' => 0,
            ]);

            $contactsCount = 0;
            Contact::query()->orderBy('id')->chunk(200, function ($contacts) use ($snapshot, &$contactsCount) {
                foreach ($contacts as $contact) {
                    SnapshotContact::query()->create([
                        'snapshot_id' => $snapshot->id,
                        'contact_id' => $contact->id,
                        'data_json' => json_encode($contact->getAttributes()),
                    ]);
                    $contactsCount++;
                }
            });

            $referencesCount = 0;
            foreach (array_keys(ReferenceCatalog::tables()) as $table) {
                foreach (DB::table($table)->orderBy('id')->get() as $row) {
                    SnapshotReference::query()->create([
                        'snapshot_id' => $snapshot->id,
                        'table_name' => $table,
                        'reference_id' => $row->id,
                        'data_json' => json_encode($row),
                    ]);
                    $referencesCount++;
                }
            }

            $snapshot->status = 'completed';
            $snapshot->contacts_count = $contactsCount;
            $snapshot->references_count = $referencesCount;
            $snapshot->save();

            return $snapshot;
        });
    }

    public static function restore(VersionSnapshot $snapshot, int $userId, bool $createBackup = true): ?VersionSnapshot
    {
        if ($snapshot->status !== 'completed') {
            throw new RuntimeException('Only completed snapshots can be restored.');
        }

        $backup = null;
        if ($createBackup) {
            $backup = self::create(
                $userId,
                'Automatic backup before restoring '.$snapshot->version_name
            );
        }

        DB::transaction(function () use ($snapshot) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                $type = $snapshot->snapshot_type ?: 'full';
                if (in_array($type, ['full', 'references'], true)) {
                    self::restoreReferences($snapshot);
                }
                if (in_array($type, ['full', 'contacts'], true)) {
                    self::restoreContacts($snapshot);
                }
                self::assertRestored($snapshot);
            } finally {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        });

        return $backup;
    }

    private static function restoreReferences(VersionSnapshot $snapshot): void
    {
        foreach (array_keys(ReferenceCatalog::tables()) as $table) {
            $columns = Schema::getColumnListing($table);
            $rows = SnapshotReference::query()
                ->where('snapshot_id', $snapshot->id)
                ->where('table_name', $table)
                ->orderBy('reference_id')
                ->get();

            DB::table($table)->delete();
            foreach ($rows as $row) {
                $data = json_decode((string) $row->data_json, true);
                if (!is_array($data) || empty($data['id']) || !isset($data['name']) || trim((string) $data['name']) === '') {
                    throw new RuntimeException('Snapshot reference data is incomplete for '.$table.'.');
                }
                $insert = self::onlyColumns($data, $columns);
                $insert['id'] = (int) $data['id'];
                $insert['name'] = (string) $data['name'];
                if (array_key_exists('display_index', $insert) && ($insert['display_index'] === '' || $insert['display_index'] === null)) {
                    $insert['display_index'] = null;
                }
                DB::table($table)->insert($insert);
            }
        }
    }

    private static function restoreContacts(VersionSnapshot $snapshot): void
    {
        $columns = Schema::getColumnListing('contacts');
        $importIds = DB::table('imported_data')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $refIds = [];
        foreach ([
            'title_id' => 'titles',
            'designation_id' => 'designations',
            'department_id' => 'departments',
            'institute_id' => 'institutes',
            'regional_station_id' => 'regional_stations',
            'unit_id' => 'units',
            'contact_type_id' => 'contact_types',
            'contact_status_id' => 'contact_statuses',
        ] as $column => $table) {
            $refIds[$column] = DB::table($table)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        DB::table('contacts')->delete();
        $rows = SnapshotContact::query()
            ->where('snapshot_id', $snapshot->id)
            ->orderBy('contact_id')
            ->get();

        foreach ($rows as $row) {
            $data = json_decode((string) $row->data_json, true);
            if (!is_array($data) || empty($data['id']) || trim((string) ($data['fullName'] ?? '')) === '') {
                throw new RuntimeException('Snapshot contact data is incomplete.');
            }
            $insert = self::onlyColumns($data, $columns);
            $insert['id'] = (int) $data['id'];
            $insert['fullName'] = (string) $data['fullName'];
            $insert['created_at'] = $data['created_at'] ?? now()->format('Y-m-d H:i:s');
            if (!empty($insert['import_id']) && !in_array((int) $insert['import_id'], $importIds, true)) {
                $insert['import_id'] = null;
            }
            foreach ($refIds as $column => $ids) {
                if (!empty($insert[$column]) && !in_array((int) $insert[$column], $ids, true)) {
                    $insert[$column] = null;
                }
            }
            DB::table('contacts')->insert($insert);
        }
    }

    private static function assertRestored(VersionSnapshot $snapshot): void
    {
        $type = $snapshot->snapshot_type ?: 'full';
        if (in_array($type, ['full', 'contacts'], true)) {
            $expected = SnapshotContact::query()->where('snapshot_id', $snapshot->id)->count();
            $actual = DB::table('contacts')->count();
            if ($expected !== $actual) {
                throw new RuntimeException('Restored contact count does not match the snapshot.');
            }
        }
        if (in_array($type, ['full', 'references'], true)) {
            $expected = SnapshotReference::query()->where('snapshot_id', $snapshot->id)->count();
            $actual = 0;
            foreach (array_keys(ReferenceCatalog::tables()) as $table) {
                $actual += DB::table($table)->count();
            }
            if ($expected !== $actual) {
                throw new RuntimeException('Restored reference count does not match the snapshot.');
            }
        }
    }

    private static function onlyColumns(array $data, array $columns): array
    {
        $out = [];
        foreach ($columns as $column) {
            if (array_key_exists($column, $data)) {
                $out[$column] = $data[$column];
            }
        }
        return $out;
    }
}
