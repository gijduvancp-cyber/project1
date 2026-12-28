<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Casts\BinaryUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait HasBinaryUuid
{
    protected static function bootHasBinaryUuid(): void
    {
        static::creating(function ($model): void {
            if ($model->uuid === null) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function scopeByUuid(Builder $query, string $uuid): Builder
    {
        return $query->where('uuid', BinaryUuid::encode($uuid));
    }
}
