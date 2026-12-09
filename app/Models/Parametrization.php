<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametrization extends Model
{
    protected $table = 'parametrizations';

    protected $fillable = [
        'key',
        'value',
        'type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}