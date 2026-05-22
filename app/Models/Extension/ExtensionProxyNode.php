<?php

namespace App\Models\Extension;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExtensionProxyNode extends Model
{
    protected $fillable = [
        'slug',
        'label',
        'location',
        'country_code',
        'host',
        'socks_port',
        'http_proxy_port',
        'http_proxy_host',
        'status',
        'max_sessions',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'socks_port' => 'integer',
            'http_proxy_port' => 'integer',
            'max_sessions' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExtensionProxySession::class, 'extension_proxy_node_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function effectiveHttpHost(): string
    {
        return $this->http_proxy_host ?: $this->host;
    }
}
