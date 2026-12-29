<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Counter extends Model
{
    protected $fillable = ['name', 'active'];

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(QueueEntry::class);
    }

    /** The ticket this counter is serving now, if any. */
    public function serving(): ?QueueEntry
    {
        return $this->tickets()->today()->where('status', QueueEntry::IN_SERVICE)->first();
    }

    /** Everyone this counter could call, oldest first. */
    public function line()
    {
        return QueueEntry::today()
            ->where('status', QueueEntry::WAITING)
            ->whereIn('service', $this->services()->pluck('slug'))
            ->orderBy('id');
    }
}
