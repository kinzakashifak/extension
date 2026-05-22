<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VpsGroup extends Model
{
    protected $fillable = ['name', 'description', 'city', 'country_code', 'country_name'];

    public function servers()
    {
        return $this->belongsToMany(VpsServer::class, 'vps_group_server')
            ->withPivot('role');
    }
}
