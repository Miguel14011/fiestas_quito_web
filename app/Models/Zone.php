<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'description'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }
}
