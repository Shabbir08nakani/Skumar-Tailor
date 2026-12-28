<?php

namespace App\Models\Concerns;

/**
 * Readable ids such as CUS-000001. Models define publicIdColumn() and publicIdPrefix().
 * Built from the row id, so two admins saving at once cannot get the same one.
 */
trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::created(function ($model): void {
            $model->{static::publicIdColumn()} = sprintf('%s-%06d', static::publicIdPrefix(), $model->id);
            $model->saveQuietly();
        });
    }

    abstract public static function publicIdColumn(): string;

    abstract public static function publicIdPrefix(): string;
}
