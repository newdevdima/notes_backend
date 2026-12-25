<?php

namespace App\Services;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DroitsNotesService
{
    // Bloque la requête (403) si l'utilisateur n'est pas un prof qui enseigne ce module ou cet élément.
    // $elmId = null : l'action concerne tout le module (enregistrement de la moyenne).
    public function verifier(?array $user, int $moduleId, ?int $elmId, int $academicYearId): void
    {
        // 1. le rôle, lu dans le token Keycloak
        if (! in_array(config('services.keycloak.role_prof'), $user['roles'] ?? [], true)) {
            $this->refuser($user, $moduleId, $elmId, 'Seul un professeur peut modifier les notes.');
        }

        // 2. ce que ce prof enseigne cette année-là
        $enseigne = collect($this->affectations($user['id'], $academicYearId))->contains(
            fn ($a) => (int) $a['module_id'] === $moduleId
                && ($a['elm_id'] === null        // le prof a tout le module
                    || $elmId === null           // moyenne : un seul élément du module suffit
                    || (int) $a['elm_id'] === $elmId)
        );

        if (! $enseigne) {
            $this->refuser($user, $moduleId, $elmId, $elmId === null
                ? "Tu n'enseignes pas ce module."
                : "Tu n'enseignes pas cet élément de module.");
        }
    }

    // ex. [['module_id' => 3, 'elm_id' => 10], ['module_id' => 5, 'elm_id' => null]]
    private function affectations(string $userId, int $academicYearId): array
    {
        try {
            return Http::acceptJson()
                ->timeout(5)
                ->get(config('services.affectations.url') . '/enseignants/' . rawurlencode($userId) . '/affectations', [
                    'academic_year_id' => $academicYearId,
                ])
                ->throw()
                ->json() ?? [];
        } catch (HttpClientException $e) {
            report($e);
            abort(502, 'API des affectations indisponible.');
        }
    }

    // le refus est noté dans storage/logs/laravel.log, avec l'id Keycloak de l'utilisateur
    private function refuser(?array $user, int $moduleId, ?int $elmId, string $message): never
    {
        Log::warning("Modification refusée : {$message}", [
            'user_id'   => $user['id'] ?? null,
            'roles'     => $user['roles'] ?? [],
            'module_id' => $moduleId,
            'elm_id'    => $elmId,
        ]);

        abort(403, $message);
    }
}
