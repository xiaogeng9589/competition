<?php

namespace App\Events;

use App\Models\Patient\RegisterRecord;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RegisterRecordUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $registerRecord;
    public $action; // 'created', 'updated', 'cancelled', 'called'
    public $clinicId;

    /**
     * Create a new event instance.
     */
    public function __construct(RegisterRecord $registerRecord, string $action)
    {
        $this->registerRecord = $registerRecord->load(['patient', 'department', 'doctor']);
        $this->action = $action;
        $this->clinicId = $registerRecord->clinic_id;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('workspace.clinic.' . $this->clinicId . '.registers'),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'register.updated';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'register' => [
                'id' => $this->registerRecord->id,
                'patient_id' => $this->registerRecord->patient_id,
                'patient' => [
                    'id' => $this->registerRecord->patient->id,
                    'name' => $this->registerRecord->patient->name,
                    'gender' => $this->registerRecord->patient->gender,
                    'age' => $this->registerRecord->patient->age,
                    'phone' => $this->registerRecord->patient->phone,
                ],
                'department' => [
                    'id' => $this->registerRecord->department->id ?? null,
                    'name' => $this->registerRecord->department->name ?? '',
                ],
                'doctor' => [
                    'id' => $this->registerRecord->doctor->id ?? null,
                    'real_name' => $this->registerRecord->doctor->real_name ?? '',
                ],
                'queue_no' => $this->registerRecord->queue_no,
                'status' => $this->registerRecord->status,
                'fee' => $this->registerRecord->fee,
                'register_time' => $this->registerRecord->register_time,
                'visit_date' => $this->registerRecord->visit_date,
                'updated_at' => $this->registerRecord->updated_at,
            ],
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Determine if this event should broadcast.
     */
    public function broadcastWhen(): bool
    {
        return true;
    }
}
