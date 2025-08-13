<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventStore extends Model
{
    use HasFactory;

    protected $fillable = [
        'aggregate_type',
        'aggregate_id',
        'event_type',
        'event_data',
        'metadata',
        'version',
        'occurred_at',
    ];

    protected $casts = [
        'event_data' => 'array',
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function scopeForAggregate($query, string $aggregateType, string $aggregateId)
    {
        return $query->where('aggregate_type', $aggregateType)
                    ->where('aggregate_id', $aggregateId)
                    ->orderBy('version');
    }

    public function scopeByEventType($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    public function scopeAfterVersion($query, int $version)
    {
        return $query->where('version', '>', $version);
    }
}
