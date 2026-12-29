<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = ['name', 'slug', 'prefix', 'active', 'sort'];

    protected $attributes = ['active' => true, 'sort' => 0];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function counters(): BelongsToMany
    {
        return $this->belongsToMany(Counter::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(QueueEntry::class, 'service', 'slug');
    }

    /** Services people can join now, in display order. */
    public static function open(): Collection
    {
        return static::where('active', true)->orderBy('sort')->orderBy('id')->get();
    }
}
