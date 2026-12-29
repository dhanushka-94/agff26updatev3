<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportedData extends Model
{
    protected $table = 'imported_data';

    public $timestamps = false;

    protected $fillable = [
        'file_name',
        'records_imported',
        'import_date',
    ];

    protected $casts = [
        'import_date' => 'datetime',
        'records_imported' => 'integer',
    ];
}
