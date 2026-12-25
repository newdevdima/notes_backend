<?php
 
namespace App\Validation;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
 
class NoteHistoryValidator
{
    /**
     * @throws ValidationException
     */
 
    public static function storeRules(): array
    {
        return [
            'elm_id'           => 'required|integer',
            'filiere_id'       => 'required|integer',
            'module_id'        => 'required|integer',
            'academic_year_id' => 'required|integer',
            'etudiant_id'      => 'required|integer',
            //'user_id'          => 'required|integer',
            'note'             => 'required|numeric|between:0,20',
            //'penalite'         => 'required|numeric|min:0',
            'session'          => 'required|integer|in:1,2',
 
        ];
    }
 
    public static function indexRules(): array
    {
        return [
            'etudiant_id'      => 'required|integer',
            'elm_id'           => 'required|integer',
            'filiere_id'       => 'nullable|integer',
            'module_id'        => 'nullable|integer',
            'academic_year_id' => 'nullable|integer',
            'session'          => 'nullable|integer|in:1,2',
            'user_id'          => 'nullable|string', // id Keycloak (UUID texte)
            'per_page'         => 'nullable|integer|min:1|max:100',
            'page'             => 'sometimes|integer|min:1' ,
        ];
    }
 
    public static function messages(): array
    {
        return [
            '*.required'     => 'Le champ :attribute est obligatoire.',
            '*.integer'      => 'Le champ :attribute doit être un entier.',
            'note.between'   => 'La note doit être entre 0 et 20.',
            'session.in'     => 'La session doit être 1 ou 2.',
        ];
    }
 
    // Valide et renvoie les données propres (lance une erreur 422 si invalide)
    public static function validateStore(array $data): array
    {
        return Validator::make($data, self::storeRules(), self::messages())->validate();
    }
 
    public static function validateIndex(array $data): array
    {
        return Validator::make($data, self::indexRules(), self::messages())->validate();
    }
}
 
 