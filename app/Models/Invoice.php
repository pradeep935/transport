<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $table = 'invoices';

    protected $guarded = ['id'];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }
}
