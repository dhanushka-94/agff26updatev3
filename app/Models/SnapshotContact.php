<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SnapshotContact extends Model
{
    protected $table = 'snapshot_contacts';

    public $timestamps = false;

    protected $fillable = [
        'snapshot_id',
        'contact_id',
        'data_json',
    ];
}
