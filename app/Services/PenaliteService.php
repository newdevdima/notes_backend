<?php
// app/Services/PenaliteService.php
namespace App\Services;


use Illuminate\Support\Facades\Http;

class PenaliteService
{
    public function get(int $etudiantId, int $elmId): float
    {
        $response = Http::timeout(5)
            ->get(config('services.penalites.url') , [
                'etudiant_id' => $etudiantId,
                'elm_id'      => $elmId,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('API pénalités indisponible');
        }

        return (float) ($response->json('penalite') ?? 0);
    }
}
