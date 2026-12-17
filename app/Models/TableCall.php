<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TableCall extends Model
{
    protected $fillable = [
        'table_id',
        'chair_id',
        'table_number',
        'chair_number',
        'guest_name',
        'message',
        'status',
        'handled_by',
        'handled_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];
}
