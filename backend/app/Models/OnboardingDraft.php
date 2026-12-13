<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnboardingDraft extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'encrypted:array'];
    }
}
