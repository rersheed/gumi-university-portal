<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['invoice_id', 'fee_item_id', 'description', 'amount'];

    protected $casts = ['amount' => 'float'];
}
