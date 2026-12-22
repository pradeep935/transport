<?php

namespace App\Models;

use App\Enums\AccountStatus;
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

    /** Replace the cities this driver likes to drive to. */
    public function preferCities(array $cityIds): void
    {
        DB::table('driver_preferred_cities')->where('driver_id', $this->id)->delete();
        DB::table('driver_preferred_cities')->insert(array_map(fn ($cityId) => ['driver_id' => $this->id, 'city_id' => $cityId], array_values(array_unique($cityIds))));
    }

    public function preferredCities(): string
    {
        return DB::table('driver_preferred_cities as p')->join('cities as c', 'c.id', '=', 'p.city_id')->where('p.driver_id', $this->id)->pluck('c.name')->implode(', ');
    }

    /** Company drivers Wheeltrack has not activated yet; owner drivers wait with their account. */
    public static function waitingCount(): int
    {
        return static::whereNull('party_id')->where('account_status_id', AccountStatus::PendingReview->value)->count();
    }

    /** Every driver with the transporter they are linked to, if any. */
    public static function adminList(string $search, int $statusId = 0, string $worksWith = '', int $perPage = 25)
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return static::with('user')->latest('id')
            ->when($statusId, fn ($q) => $q->where('account_status_id', $statusId))
            ->when($worksWith === 'owner', fn ($q) => $q->whereNotNull('party_id'))
            ->when($worksWith === 'company', fn ($q) => $q->whereNull('party_id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                ->orWhere('public_code', 'like', $like)->orWhereHas('user', fn ($u) => $u->where('mobile', 'like', $like))))
            ->paginate($perPage)->withQueryString();
    }
}
