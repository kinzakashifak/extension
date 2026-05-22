<?php

namespace App\Models\Extension;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExtensionProxySession extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'extension_proxy_node_id',
        'proxy_username',
        'proxy_password_hash',
        'device_fingerprint',
        'client_ip',
        'sanctum_token_id',
        'status',
        'expires_at',
        'last_heartbeat_at',
        'disconnected_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'disconnected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $session) {
            if (empty($session->id)) {
                $session->id = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(ExtensionProxyNode::class, 'extension_proxy_node_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expires_at->isFuture();
    }
}
