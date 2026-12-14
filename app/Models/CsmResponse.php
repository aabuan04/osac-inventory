<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CsmResponse extends Model
{
    protected $guarded = [];

    protected $casts = [
        'interventions' => 'array',
        'beneficiary_categories' => 'array',
        'client_flags' => 'array',
        'birthdate' => 'date',
    ];

    public function receiving()
    {
        return $this->belongsTo(Receiving::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
