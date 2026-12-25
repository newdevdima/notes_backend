<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    protected $table = 'last_elm_notes';

    protected $fillable = [
        'notes_history_id',
    ];
    
    public function history()
    {
         return $this->belongsTo(NotesHistory::class, 'notes_history_id');
    }
}
