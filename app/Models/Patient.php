<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'birth_date',
        'cpf',
        'phone',
        'email',
        'insurance',
        'takes_medication',
        'medication_details',
        'status',
    ];

    protected $casts = [
        'takes_medication' => 'boolean',
    ];

    public function dependents()
    {
        return $this->hasMany(PatientDependent::class);
    }

    public function medications()
    {
        return $this->hasMany(PatientMedication::class);
    }
}