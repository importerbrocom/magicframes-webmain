<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name', 'email', 'phone', 'event_type', 'event_date', 'events', 'message', 'status', 'admin_notes',
    'source_page', 'ip_address', 'user_agent', 'status_changed_at',
    'crm_lead_id', 'crm_synced_at', 'crm_error', 'crm_attempts',
])]
class Enquiry extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_CONTACTED => 'Contacted',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
    ];

    protected function casts(): array
    {
        return ['event_date' => 'date', 'events' => 'array', 'status_changed_at' => 'datetime', 'crm_synced_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $enquiry) {
            if ($enquiry->isDirty('status')) {
                $enquiry->status_changed_at = now();
            }
        });
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * The events as a list of ['type','date','place'], also for old enquiries that only have event_type/event_date.
     *
     * @return list<array{type:?string,date:?string,place:?string}>
     */
    public function eventList(): array
    {
        if ($this->events) {
            return array_values($this->events);
        }
        if ($this->event_type || $this->event_date) {
            return [['type' => $this->event_type, 'date' => $this->event_date?->format('Y-m-d'), 'place' => null]];
        }

        return [];
    }

    /** One line per event, e.g. "Wedding — 12 Feb 2027 — Kochi". */
    public function eventsSummary(string $glue = "\n"): string
    {
        return collect($this->eventList())->map(fn ($e) => collect([
            $e['type'] ?? null,
            ! empty($e['date']) ? \Illuminate\Support\Carbon::parse($e['date'])->format('d M Y') : null,
            $e['place'] ?? null,
        ])->filter()->implode(' — '))->filter()->implode($glue);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
