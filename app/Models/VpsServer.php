<?php

namespace App\Models;

use App\Observers\VpsServerObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy(VpsServerObserver::class)]
class VpsServer extends Model
{
    protected $fillable = [
        'name',
        'username',
        'ip_address',
        'private_key',
        'password',
        'port',
        'domain',
        'bandwidth',
        'ram_limit',
        'cpu_limit',
        'disk_limit',
        'bandwidth_limit_per_second',
        'status',
        'cpu_usage',
        'ram_usage',
        'disk_usage',
        'total_mbit_per_s',
        'health_score',
        'country_code',
        'city',
    ];

    protected $hidden = [
        'private_key',
        'password',
    ];

    public function groups()
    {
        return $this->belongsToMany(VpsGroup::class, 'vps_group_server')
            ->withPivot('role');
    }

    public function isActive()
    {
        return $this->status === true;
    }

    /**
     * Get the metrics for this VPS server.
     */
    public function metrics()
    {
        return $this->hasMany(VpsMetric::class);
    }

    /**
     * Get the latest metric for this server.
     */
    public function latestMetric()
    {
        return $this->hasOne(VpsMetric::class)->latest();
    }
}
