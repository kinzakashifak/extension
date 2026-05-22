<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VpsServerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'ip_address' => $this->ip_address,
            'domain' => $this->domain,
            'port' => $this->port,
            'status' => (bool) $this->status,

            // Health stats
            'cpu_usage' => $this->cpu_usage,
            'ram_usage' => $this->ram_usage,
            'disk_usage' => $this->disk_usage,
            'total_mbit_per_s' => $this->total_mbit_per_s,
            'health_score' => $this->health_score,

            // Limits
            'bandwidth' => $this->bandwidth,
            'bandwidth_limit_per_second' => $this->bandwidth_limit_per_second,
            'ram_limit' => $this->ram_limit,
            'cpu_limit' => $this->cpu_limit,
            'disk_limit' => $this->disk_limit,

            // Pivot role (optional if loaded via group)
            'role' => $this->pivot->role ?? null,

            'created_at' => $this->created_at,
        ];
    }
}
