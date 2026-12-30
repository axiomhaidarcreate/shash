<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarehouseStocktakeItem extends Model
{
    protected $guarded = [];

    public function stocktake()
    {
        return $this->belongsTo(WarehouseStocktake::class, 'warehouse_stocktake_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
