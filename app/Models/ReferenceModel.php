<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

abstract class ReferenceModel extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'display_index',
    ];

    protected $casts = [
        'display_index' => 'integer',
    ];
}
