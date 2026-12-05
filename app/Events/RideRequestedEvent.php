<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideRequestedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Ride $ride) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('rides.category.' . $this->ride->category),
            new Channel('admin.dispatch'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ride.requested';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->ride->id,
            'category' => $this->ride->category,
            'origin_address' => $this->ride->origin_address,
            'destination_address' => $this->ride->destination_address,
            'fare_cents' => $this->ride->fare_cents,
            'status' => $this->ride->status,
            'requires_female_driver' => $this->ride->category === 'eco_mulher',
        ];
    }
}
