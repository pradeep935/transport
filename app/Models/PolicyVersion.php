<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyVersion extends Model
{
    protected $guarded = ['id'];

    public static function latestPublished(int $policyTypeId): ?self
    {
        return static::join('policy_types', 'policy_types.id', '=', 'policy_versions.policy_type_id')
            ->where('policy_type_id', $policyTypeId)->whereNotNull('published_at')->orderByDesc('version')
            ->first(['policy_versions.id', 'policy_types.name', 'policy_versions.body']);
    }
}
