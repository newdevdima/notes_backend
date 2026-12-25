<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;

class PeriodeSaisieService
{
    // bloque la requête si la saisie n'est pas ouverte
    public function verifier(int $moduleId, int $elmId): void
    {
        try {
            $periodes = Http::acceptJson()
                ->timeout(5)
                ->get(config('services.periodes.url') . "/modules/{$moduleId}/periodes")
                ->throw()
                ->json();
        } catch (HttpClientException $e) {
            report($e);
            abort(502, 'API des périodes indisponible.');
        }

        $periode = collect($periodes)->firstWhere('elm_id', $elmId);

        abort_if($periode === null, 422, "Aucune période trouvée pour cet élément dans ce module.");

        $debut = Carbon::parse($periode['date_debut'])->startOfDay();
        $fin   = Carbon::parse($periode['date_fin'])->endOfDay();

        abort_unless(
            now()->between($debut, $fin),
            403,
            "Saisie fermée : période {$periode['periode']} du {$debut->format('d/m/Y')} au {$fin->format('d/m/Y')}."
        );
    }
}