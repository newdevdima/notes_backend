<?php

namespace App\Services;

use App\Models\Note;
use Illuminate\Support\Collection;
use App\Models\NotesWithCalculation;

class CalculNoteService
{
    public function __construct(private PoidsService $poids) {}

    public function module(int $etudiantId, int $moduleId, int $academicYearId): array
    {
        $poids = $this->poids->forModule($moduleId);

        $normale    = $this->notesSession($etudiantId, $moduleId, $academicYearId, 1);
        $rattrapage = $this->notesSession($etudiantId, $moduleId, $academicYearId, 2);

        return [
            'avec_penalite' => $this->calculer($normale, $rattrapage, $poids, true),
            'sans_penalite' => $this->calculer($normale, $rattrapage, $poids, false),
        ];
    }

    private function calculer(Collection $notesN, Collection $notesR, array $poids, bool $avecPenalite): array
    {
        // aucune note dans les deux sessions
        if ($notesN->isEmpty() && $notesR->isEmpty()) {
            return [
                'moyenne_normale'          => null,
                'moyenne_apres_rattrapage' => null,
                'moyenne_finale'           => null,
                'valide'                   => false,
                'elements'                 => [],
            ];
        }

        // I9 : moyenne pondérée avant rattrapage
        $elements        = $this->notesElements($notesN, $poids, $avecPenalite);
        $normale         = $this->moyenne($elements, $poids);
        $apresRattrapage = null;
        $finale          = $normale;

        // rattrapage seulement si I9 < 12
        if ($normale < 12 && $notesR->isNotEmpty()) {
            $rattrapage = $this->notesElements($notesR, $poids, $avecPenalite);

            // meilleure note de chaque élément
            foreach ($elements as $elmId => $note) {
                $elements[$elmId] = max($note, $rattrapage[$elmId]);
            }

            // T9 : moyenne pondérée des max, puis plafond à 12
            $apresRattrapage = $this->moyenne($elements, $poids);
            $finale          = min($apresRattrapage, 12);
        }

        return [
            'moyenne_normale'          => $notesN->isEmpty() ? null : $normale,
            'moyenne_apres_rattrapage' => $apresRattrapage,
            'moyenne_finale'           => $finale,
            'valide'                   => $finale >= 12 && min($elements) >= 5,
            'elements'                 => $elements,
        ];
    }

    private function notesSession(int $etudiantId, int $moduleId, int $yearId, int $session): Collection
    {
        return Note::with('history')
            ->whereHas('history', fn ($q) => $q
                ->where('etudiant_id', $etudiantId)
                ->where('module_id', $moduleId)
                ->where('academic_year_id', $yearId)
                ->where('session', $session))
            ->get()
            ->mapWithKeys(fn ($n) => [
                $n->history->elm_id => [
                    'note'     => (float) $n->history->note,
                    'penalite' => (float) $n->history->penalite,
                ],
            ]);
    }

    // note de chaque élément, 0 si absente
    private function notesElements(Collection $notes, array $poids, bool $avecPenalite): array
    {
        $elements = [];
        foreach ($poids as $elmId => $p) {
            $note     = $notes[$elmId]['note'] ?? 0;
            $penalite = $avecPenalite ? ($notes[$elmId]['penalite'] ?? 0) : 0;

            $elements[$elmId] = max($note - $penalite, 0);
        }

        return $elements;
    }

    private function moyenne(array $elements, array $poids): float
    {
        $somme = 0;
        foreach ($poids as $elmId => $p) {
            $somme += $elements[$elmId] * $p;
        }

        return round($somme / array_sum($poids), 3);
    }

    public function enregistrer(int $etudiantId, int $moduleId, int $academicYearId, int $filiereId): array
    {
        $resultat = $this->module($etudiantId, $moduleId, $academicYearId);
        $avec = $resultat['avec_penalite'];
        $sans = $resultat['sans_penalite'];

        $lignes = [
            // session 1 : moyenne normale
            1 => $avec['moyenne_normale'] === null
                ? null
                : ['note_pre_penal' => $sans['moyenne_normale'], 'note' => $avec['moyenne_normale']],
            // session 2 : finale après rattrapage
            2 => $avec['moyenne_apres_rattrapage'] === null
                ? null
                : ['note_pre_penal' => $sans['moyenne_finale'], 'note' => $avec['moyenne_finale']],
        ];

        foreach ($lignes as $session => $valeurs) {
            $cle = [
                'etudiant_id'      => $etudiantId,
                'module_id'        => $moduleId,
                'academic_year_id' => $academicYearId,
                'session'          => $session,
            ];

            if ($valeurs === null) {
                NotesWithCalculation::where($cle)->delete();
            } else {
                NotesWithCalculation::updateOrCreate($cle, $valeurs + ['filiere_id' => $filiereId]);
            }
        }

        return $resultat;
    }
}