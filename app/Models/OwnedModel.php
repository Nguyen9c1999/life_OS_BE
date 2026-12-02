<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

abstract class OwnedModel extends Model
{
    use HasUuids;

    protected $hidden = ['user_id'];

    public function scopeOwnedBy(Builder $query, User|string $user): Builder
    {
        return $query->where('user_id', $user instanceof User ? $user->id : $user);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected static function booted(): void
    {
        static::updating(function ($model) {
            if ($model->isDirty()) {
                $model->version = (int) $model->getOriginal('version') + 1;
            }
        });
    }
}
