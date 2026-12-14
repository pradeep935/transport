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

    public static function replaceDocument(int $userId, int $oldId, int $newId): void
    {
        if (! $draft = static::where('user_id', $userId)->first()) {
            return;
        }

        $data = $draft->data;
        $data['docs'] = array_map(fn ($id) => $id === $oldId ? $newId : $id, $data['docs'] ?? []);
        $draft->update(['data' => $data]);
    }
}
