<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotesWithCalculation extends Model
{
   protected $table = 'notes_with_calculations';

    protected $fillable = [
        'filiere_id', 'module_id', 'academic_year_id',
        'etudiant_id', 'note_pre_penal','note', 'session',
    ];
    
    protected $casts = [
        'note_pre_penal' => 'decimal:3',
        'session' => 'integer',
        'note' => 'decimal:3',
    ];
 
}
