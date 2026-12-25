<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\NotesHistory;
use App\Validation\NoteHistoryValidator;
use App\Validation\NoteValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\DroitsNotesService;
use App\Services\PenaliteService; 
use App\Services\PeriodeSaisieService;

class NotesHistoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = NoteHistoryValidator::validateIndex($request->all());
        $perPage = $filters['per_page'] ?? 20;
        unset($filters['per_page'], $filters['page']); // pas des colonnes

        $history = NotesHistory::where($filters)
                    ->latest()
                    ->paginate($perPage)
                    ->withQueryString(); // garde les filtres dans les liens de page

        return response()->json($history);
    }

    
    public function store(Request $request, PenaliteService $penalites, PeriodeSaisieService $periodes, DroitsNotesService $droits)
    {
        $data = NoteHistoryValidator::validateStore($request->all());

        // seulement un prof qui enseigne ce module ou cet élément
        $droits->verifier(
            $request->attributes->get('user'),
            (int) $data['module_id'],
            (int) $data['elm_id'],
            (int) $data['academic_year_id'],
        );

        // saisie autorisée seulement pendant la période de l'élément
        $periodes->verifier((int) $data['module_id'], (int) $data['elm_id']);

        // pénalité depuis l'autre API (étudiant + élément de module)
        $data['penalite'] = $penalites->get($data['etudiant_id'], $data['elm_id']);

        // utilisateur extrait du token par le middleware
        $data['user_id'] = $request->attributes->get('user')['id'] ?? null;

        $result = DB::transaction(function () use ($data) {
            $history = NotesHistory::create($data);

            $note = Note::whereHas('history', function ($q) use ($data) {
                $q->where('etudiant_id', $data['etudiant_id'])
                ->where('filiere_id', $data['filiere_id'])
                ->where('module_id', $data['module_id'])
                ->where('elm_id', $data['elm_id']) // ajouté
                ->where('academic_year_id', $data['academic_year_id'])
                ->where('session', $data['session']);
            })->lockForUpdate()->first();

            $noteData = NoteValidator::validate(['notes_history_id' => $history->id]);

            if ($note) {
                $note->update($noteData);
            } else {
                $note = Note::create($noteData);
            }

            return $note->load('history');
        });

        return response()->json([
            'message' => 'Note enregistrée',
            'data'    => $result,
        ], 201);
    }

    public function show(NotesHistory $notesHistory)
    {
        return response()->json($notesHistory->toArray() + ['integrite_ok' => $notesHistory->isIntact()]);
    }

    public function destroy(Request $request, NotesHistory $notesHistory, PeriodeSaisieService $periodes, DroitsNotesService $droits)
    {
        // seulement un prof qui enseigne ce module ou cet élément
        $droits->verifier(
            $request->attributes->get('user'),
            (int) $notesHistory->module_id,
            (int) $notesHistory->elm_id,
            (int) $notesHistory->academic_year_id,
        );

        // suppression autorisée seulement pendant la période de l'élément
        $periodes->verifier((int) $notesHistory->module_id, (int) $notesHistory->elm_id);

        DB::transaction(function () use ($notesHistory) {
            $note = Note::where('notes_history_id', $notesHistory->id)->lockForUpdate()->first();

            if ($note) {
                $previous = NotesHistory::where('id', '!=', $notesHistory->id)
                    ->where('etudiant_id', $notesHistory->etudiant_id)
                    ->where('filiere_id', $notesHistory->filiere_id)
                    ->where('module_id', $notesHistory->module_id)
                    ->where('elm_id', $notesHistory->elm_id) // ajouté
                    ->where('academic_year_id', $notesHistory->academic_year_id)
                    ->where('session', $notesHistory->session)
                    ->latest('id') // modifié
                    ->first();

                if ($previous) {
                    $note->update(['notes_history_id' => $previous->id]);
                } else {
                    $note->delete();
                }
            }

            $notesHistory->delete();
        });

        return response()->json(['message' => 'Note supprimée']);
    }


}