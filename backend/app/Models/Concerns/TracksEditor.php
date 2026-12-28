<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Auth;

/** Records which admin created and last changed a row. */
trait TracksEditor
{
    protected static function bootTracksEditor(): void
    {
        static::creating(function ($model): void {
            $model->created_by ??= Auth::id();
            $model->updated_by ??= Auth::id();
        });

        static::updating(function ($model): void {
            $model->updated_by = Auth::id() ?? $model->updated_by;
        });
    }
}
