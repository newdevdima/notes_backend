<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotesHistory extends Model
{
    protected $table = 'notes_history';

    protected $fillable = [
        'elm_id','filiere_id', 'module_id', 'academic_year_id',
        'etudiant_id', 'user_id', 'note', 'session', 'penalite',
    ];
    

    protected $casts = [
        'note' => 'decimal:3',
        'date_modification' => 'datetime',
        'session' => 'integer',
        'penalite' => 'decimal:3',
    ];

    public function note()
    {
        return $this->hasOne(Note::class, 'notes_history_id');
    }

    protected static function booted(): void
    {
        static::creating(function (NotesHistory $h) {
            $h->hmac = $h->computeHmac();
        });
    }

    public function computeHmac(): string
    {
        // ordre et format fixes : sinon le même contenu donnerait un hash différent
        $payload = implode('|', [
            $this->etudiant_id,
            $this->elm_id,
            $this->module_id,
            $this->filiere_id,
            $this->academic_year_id,
            number_format((float) $this->note, 3, '.', ''),
        ]);

        return hash_hmac('sha256', $payload, config('services.notes.hmac_key'));
    }

    public function isIntact(): bool
    {
        return $this->hmac !== null && hash_equals($this->hmac, $this->computeHmac());
    }

}
