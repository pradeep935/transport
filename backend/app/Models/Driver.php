<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Driver extends Model
{
    use SoftDeletes;

    protected $table = 'drivers';

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public static function byMobile(string $mobile): ?self
    {
        $user = User::where('mobile', $mobile)->first();

        return $user ? static::where('user_id', $user->id)->first() : null;
    }

    public function preferredCities(): string
    {
        return DB::table('driver_preferred_cities as p')->join('cities as c', 'c.id', '=', 'p.city_id')->where('p.driver_id', $this->id)->pluck('c.name')->implode(', ');
    }
}
