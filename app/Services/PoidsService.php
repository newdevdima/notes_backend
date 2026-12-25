<?php 
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PoidsService
{
    /** @return array<int, float> ex. [10 => 0.6, 11 => 0.4] */
    public function forModule(int $moduleId): array
    {
        return Cache::remember("poids_module_{$moduleId}", now()->addHour(), function () use ($moduleId) {
            $response = Http::timeout(5)->get(config('services.poids.url'), ['module_id' => $moduleId]);

            $response->throw();

            $poids = collect($response->json('elements', []))
                ->mapWithKeys(fn ($e) => [(int) $e['elm_id'] => (float) $e['poids']])
                ->all();

            if (empty($poids)) {
                throw new \RuntimeException("Aucun poids pour le module {$moduleId}");
            }

            return $poids;
        });
    }
}