<?php

namespace App\Validation;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class NoteValidator
{
    /**
     * @throws ValidationException
     */
    public static function validate(array $input): array
    {
        return Validator::make($input, [
            'notes_history_id' => 'required|integer|exists:notes_history,id',
        ], [
            'notes_history_id.required' => "L'historique de la note est obligatoire.",
            'notes_history_id.exists'   => "Cet historique de note n'existe pas.",
        ])->validate();
    }
}
