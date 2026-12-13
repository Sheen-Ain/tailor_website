<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Karigar extends Model
{
    protected $fillable = ['name', 'phone', 'specialty', 'address', 'note', 'active'];
    protected function casts(): array { return ['active' => 'boolean', 'master_slot' => 'integer']; }
    public function assignments() { return $this->hasMany(DressAssignment::class); }
    public function photo() { return $this->hasOne(KarigarPhoto::class); }
}
