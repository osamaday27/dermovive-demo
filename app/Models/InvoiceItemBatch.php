<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItemBatch extends Model
{
    protected $guarded = ['id'];

    public function batch()
    {
        return $this->belongsTo(ProductBatch::class, 'product_batch_id');
    }
}
