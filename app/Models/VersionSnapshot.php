<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VersionSnapshot extends Model
{
    protected $table = 'version_snapshots';

    public $timestamps = false;

    protected $fillable = [
        'version_name',
        'version_description',
        'created_by',
        'created_at',
        'snapshot_type',
        'status',
        'contacts_count',
        'references_count',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'contacts_count' => 'integer',
        'references_count' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function snapshotContacts(): HasMany
    {
        return $this->hasMany(SnapshotContact::class, 'snapshot_id');
    }

    public function snapshotReferences(): HasMany
    {
        return $this->hasMany(SnapshotReference::class, 'snapshot_id');
    }
}
