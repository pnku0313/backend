<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    protected $fillable = ['name', 'state_id']; 
    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function country()
    {
        return $this->hasOneThrough(
            Country::class,
            State::class,   
            'id',            // Foreign key on states table (state.id)
            'id',            // Foreign key on countries table (country.id)
            'state_id',      // Local key on cities table
            'country_id'     // Local key on states table
        );
    }
}
