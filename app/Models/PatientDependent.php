<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientDependent extends Model
{
    protected $fillable = ['patient_id', 'name', 'relationship', 'birth_date', 'cpf'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}