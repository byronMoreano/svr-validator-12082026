<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Parametrization extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'category',
        'description',
        'editable',
        'is_active',
    ];

    protected $casts = [
        'editable' => 'boolean',
        'is_active' => 'boolean',
    ];
}