<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SnapshotReference extends Model
{
    protected $table = 'snapshot_references';

    public $timestamps = false;

    protected $fillable = [
        'snapshot_id',
        'table_name',
        'reference_id',
        'data_json',
    ];
}
