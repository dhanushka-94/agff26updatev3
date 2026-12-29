<?php

namespace App\Http\Controllers;

use App\Models\VersionSnapshot;
use App\Support\ActivityLogger;
use App\Support\SnapshotService;
use Illuminate\Http\Request;

class VersionController extends Controller
{
    public function index()
    {
        return view('versions.index', [
            'snapshots' => VersionSnapshot::query()->with('creator')->orderByDesc('created_at')->paginate(20),
            'nextVersion' => SnapshotService::nextVersion(),
        ]);
    }

    public function store(Request $request)
    {
        $description = trim((string) $request->input('version_description', ''));
        if (mb_strlen($description) > 2000) {
            return back()->withErrors(['version_description' => 'Description cannot exceed 2000 characters.']);
        }
        $snapshot = SnapshotService::create(
            (int) $request->user()->id,
            $description,
            $request->boolean('increment_major')
        );
        ActivityLogger::log('create', 'snapshot', $snapshot->id, [
            'snapshot_name' => $snapshot->version_name,
            'contacts_count' => $snapshot->contacts_count,
            'references_count' => $snapshot->references_count,
        ]);
        return redirect()->route('versions.show', $snapshot)->with('success', 'Snapshot created.');
    }

    public function show(VersionSnapshot $version)
    {
        $version->load('creator');
        return view('versions.show', [
            'snapshot' => $version,
            'contacts' => $version->snapshotContacts()->orderBy('contact_id')->paginate(25),
        ]);
    }

    public function destroy(VersionSnapshot $version)
    {
        $id = $version->id;
        $name = $version->version_name;
        $version->snapshotContacts()->delete();
        $version->snapshotReferences()->delete();
        $version->delete();
        ActivityLogger::log('delete', 'snapshot', $id, ['snapshot_name' => $name]);
        return redirect()->route('versions.index')->with('success', 'Snapshot deleted.');
    }

    public function restoreForm(VersionSnapshot $version)
    {
        return view('versions.restore', ['snapshot' => $version]);
    }

    public function restore(Request $request, VersionSnapshot $version)
    {
        if (!$request->boolean('confirm_restore') || strtoupper(trim((string) $request->input('confirm_text'))) !== 'RESTORE') {
            return back()->withErrors(['confirm_text' => 'Type RESTORE and confirm the overwrite before restoring.']);
        }

        try {
            $backup = SnapshotService::restore(
                $version,
                (int) $request->user()->id,
                $request->boolean('create_backup')
            );
        } catch (\Throwable $e) {
            ActivityLogger::log('error', 'snapshot', $version->id, [
                'snapshot_name' => $version->version_name,
                'action' => 'restore',
                'error' => $e->getMessage(),
            ]);
            return back()->withErrors(['confirm_text' => $e->getMessage()]);
        }

        ActivityLogger::log('restore', 'snapshot', $version->id, [
            'snapshot_name' => $version->version_name,
            'backup_id' => $backup?->id,
            'contacts_count' => $version->contacts_count,
            'references_count' => $version->references_count,
        ]);

        $message = 'Snapshot '.$version->version_name.' restored.';
        if ($backup) {
            $message .= ' Backup saved as '.$backup->version_name.'.';
        }

        return redirect()->route('versions.index')->with('success', $message);
    }
}
