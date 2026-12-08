<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestInvoice extends Model
{
    protected $guarded = [];

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function chair()
    {
        return $this->belongsTo(Chair::class);
    }
}
