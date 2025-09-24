<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id','name','level'];

    public function parent()
    {
        return $this->belongsTo(Area::class, 'parent_id');
    }
}
