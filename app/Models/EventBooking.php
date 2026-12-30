<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'booking_date',
        'customer_id',
        'customer_name',
        'customer_phone',
        'gender',
        'table_number',
        'table_id',
        'chair_id',
        'chair_number',
        'status',
        'transferred_to_reception',
        'transferred_at',
        'created_by',
        'admin_notes',
        'order_text',
        'arrival_time',
        'order_status',
        'rejection_reason',
    ];

    protected $casts = [
        'transferred_to_reception' => 'boolean',
        'transferred_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }
}
