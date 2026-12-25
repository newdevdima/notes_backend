<?php

namespace App\Http\Controllers;

use App\Services\CalculNoteService;
use App\Services\DroitsNotesService;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\NotesHistory;
use App\Models\NotesWithCalculation;

class CalculNoteController extends Controller
{
    public function __construct(private CalculNoteService $calcul) {}

    public function module(Request $request, int $etudiantId, int $moduleId): JsonResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer'],
        ]);

        try {
            $resultat = $this->calcul->module($etudiantId, $moduleId, (int) $data['academic_year_id']);
        } catch (HttpClientException $e) {
            report($e);

            return response()->json(['message' => 'API des poids indisponible.'], 502);
        }

        return response()->json([
            'etudiant_id'      => $etudiantId,
            'module_id'        => $moduleId,
            'academic_year_id' => (int) $data['academic_year_id'],
            'resultat'         => $resultat,
        ]);
    }

    public function store(Request $request, DroitsNotesService $droits, int $etudiantId, int $moduleId): JsonResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer'],
        ]);

        // seulement un prof qui enseigne ce module ou un de ses éléments
        $droits->verifier($request->attributes->get('user'), $moduleId, null, (int) $data['academic_year_id']);

        $cle = [
            'etudiant_id'      => $etudiantId,
            'module_id'        => $moduleId,
            'academic_year_id' => (int) $data['academic_year_id'],
        ];

        // la filière vient des notes déjà saisies
        $filiereId = NotesHistory::where($cle)->latest('id')->value('filiere_id');

        if ($filiereId === null) {
            return response()->json(['message' => 'Aucune note saisie pour ce module.'], 404);
        }

        try {
            $this->calcul->enregistrer($etudiantId, $moduleId, $cle['academic_year_id'], (int) $filiereId);
        } catch (HttpClientException $e) {
            report($e);

            return response()->json(['message' => 'API des poids indisponible.'], 502);
        }

        return response()->json([
            'message' => 'Moyenne enregistrée',
            'data'    => NotesWithCalculation::where($cle)->orderBy('session')->get(),
        ]);
    }


}