<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QueueEntry extends Model
{
    public const WAITING = 'waiting';

    public const IN_SERVICE = 'in_service';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const NO_SHOW = 'no_show';

    protected $fillable = [
        'token', 'name', 'email', 'service', 'service_number', 'status', 'queue_number',
        'queue_date', 'counter_id', 'called_at', 'last_called_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'called_at' => 'datetime',
            'last_called_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry) {
            $entry->token ??= (string) Str::uuid();
            $entry->queue_date ??= today()->toDateString();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    /** `service` holds the slug, so the relation needs another name. */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service', 'slug');
    }

    public function serviceLabel(): string
    {
        return $this->offering?->name ?? $this->service;
    }

    public function scopeToday(Builder $query): void
    {
        $query->where('queue_date', today()->toDateString());
    }

    public function isFromToday(): bool
    {
        return $this->queue_date === today()->toDateString();
    }

    /** Gives the next number of the day for this service. */
    public static function join(Service $service, ?string $name, ?string $email): self
    {
        // Locking the service keeps "next number" and "insert" together, so
        // two people joining at the same moment never get the same number.
        return DB::transaction(function () use ($service, $name, $email) {
            $service = Service::lockForUpdate()->findOrFail($service->id);
            $next = (int) static::today()->where('service', $service->slug)->max('service_number');

            // A prefix can move to another service during the day.
            do {
                $number = sprintf('%s-%03d', $service->prefix, ++$next);
            } while (static::today()->where('queue_number', $number)->exists());

            return static::create([
                'name' => $name,
                'email' => $email,
                'service' => $service->slug,
                'service_number' => $next,
                'queue_number' => $number,
                'status' => self::WAITING,
            ]);
        }, 5);
    }

    /** Calls the next person to a counter, or null if it can't call anyone. */
    public static function callNext(Counter $counter): ?self
    {
        // The locks stop two staff calling the same person, or one counter
        // being given two people.
        return DB::transaction(function () use ($counter) {
            $counter = Counter::lockForUpdate()->findOrFail($counter->id);

            if (! $counter->active || $counter->serving()) {
                return null;
            }

            $entry = $counter->line()->lockForUpdate()->first();
            $entry?->update([
                'status' => self::IN_SERVICE,
                'counter_id' => $counter->id,
                'called_at' => now(),
                'last_called_at' => now(),
            ]);

            return $entry;
        }, 5);
    }

    public function recall(): bool
    {
        return $this->moveFrom(self::IN_SERVICE, ['last_called_at' => now()]);
    }

    public function complete(): bool
    {
        return $this->moveFrom(self::IN_SERVICE, ['status' => self::COMPLETED, 'completed_at' => now()]);
    }

    public function noShow(): bool
    {
        return $this->moveFrom(self::IN_SERVICE, ['status' => self::NO_SHOW]);
    }

    public function leave(): bool
    {
        return $this->moveFrom(self::WAITING, ['status' => self::CANCELLED]);
    }

    /** Changes the ticket only if it still has the expected status. */
    private function moveFrom(string $status, array $changes): bool
    {
        $changed = static::whereKey($this->id)->where('status', $status)->update($changes) === 1;
        $this->refresh();

        return $changed;
    }

    /** People still waiting ahead of this ticket for the same service. */
    public function ahead(): Builder
    {
        return static::where('queue_date', $this->queue_date)
            ->where('service', $this->service)
            ->where('status', self::WAITING)
            ->where('id', '<', $this->id)
            ->orderBy('id');
    }

    public function peopleAhead(): int
    {
        return $this->status === self::WAITING ? $this->ahead()->count() : 0;
    }

    /** Rough minutes until this person is called, or null once they have been. */
    public function estimatedWaitMinutes(): ?int
    {
        return $this->status === self::WAITING
            ? static::estimateFor($this->service, $this->peopleAhead())
            : null;
    }

    /**
     * Everyone ahead plus whoever is being served, times the average service
     * time, shared between the counters that handle the service.
     */
    public static function estimateFor(string $service, int $ahead): int
    {
        $serving = static::today()->where('service', $service)->where('status', self::IN_SERVICE)->count();
        $counters = Counter::where('active', true)
            ->whereHas('services', fn ($query) => $query->where('slug', $service))
            ->count();

        return (int) round(($ahead + $serving) * static::averageServiceMinutes($service) / max(1, $counters));
    }

    /** Minutes this person spent at the counter, once they are completed. */
    public function serviceMinutes(): ?float
    {
        if (! $this->called_at || ! $this->completed_at) {
            return null;
        }

        return $this->called_at->diffInSeconds($this->completed_at) / 60;
    }

    /**
     * Average minutes per person for a service, based on its most recent
     * completed tickets, or the configured default without any history.
     */
    public static function averageServiceMinutes(string $service): float
    {
        $recent = static::where('service', $service)
            ->where('status', self::COMPLETED)
            ->whereNotNull('called_at')
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->limit(config('equeue.average_sample_size'))
            ->get(['called_at', 'completed_at']);

        if ($recent->isEmpty()) {
            return (float) config('equeue.default_service_minutes');
        }

        return round($recent->avg(fn (self $e) => $e->serviceMinutes()), 1);
    }
}
