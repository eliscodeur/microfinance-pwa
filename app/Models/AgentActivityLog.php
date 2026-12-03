<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentActivityLog extends Model
{
    protected $fillable = [
        'event_uuid',
        'agent_id',
        'user_id',
        'event',
        'connectivity',
        'entity_type',
        'entity_uid',
        'device_id',
        'sequence',
        'sync_uuid',
        'payload',
        'occurred_at',
        'received_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'payload' => 'array',
        'occurred_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
