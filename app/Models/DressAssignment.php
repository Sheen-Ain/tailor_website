<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DressAssignment extends Model
{
    protected $fillable = ['piece', 'karigar_id'];
    public function item() { return $this->belongsTo(OrderItem::class, 'order_item_id'); }
    public function karigar() { return $this->belongsTo(Karigar::class); }
}
