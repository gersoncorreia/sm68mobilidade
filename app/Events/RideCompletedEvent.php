<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideCompletedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Ride $ride) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('ride.' . $this->ride->id),
            new Channel('admin.dispatch'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ride.completed';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->ride->id,
            'driver_id' => $this->ride->driver_id,
            'fare_cents' => $this->ride->fare_cents,
            'status' => $this->ride->status,
            'completed_at' => $this->ride->completed_at?->toIso8601String(),
        ];
    }
}
