<?php

// Fausses API, chargées par routes/api.php en local seulement.
// Toutes les adresses commencent par /api/fake.

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------------
// Données fictives
// ---------------------------------------------------------------------------

$annees = [
    ['id' => 1, 'nom' => '2026-2027', 'courante' => true],
    ['id' => 2, 'nom' => '2025-2026', 'courante' => false], // aucune inscription, pour tester une liste vide
];

$filieres = [
    ['id' => 1, 'nom' => 'Gestion'],
    ['id' => 2, 'nom' => 'Génie informatique'],
];

// module 3 et 5 : saisie ouverte ; module 4 : saisie fermée
$modules = [
    ['id' => 3, 'filiere_id' => 2, 'nom' => 'Programmation', 'ouvert' => true],
    ['id' => 4, 'filiere_id' => 2, 'nom' => 'Réseaux', 'ouvert' => false],
    ['id' => 5, 'filiere_id' => 1, 'nom' => 'Comptabilité', 'ouvert' => true],
];

// 'absents' : étudiants de la filière qui ne sont pas inscrits à cet élément
$elements = [
    ['id' => 10, 'module_id' => 3, 'nom' => 'Algorithmique', 'poids' => 0.6, 'absents' => []],
    ['id' => 11, 'module_id' => 3, 'nom' => 'Développement web', 'poids' => 0.4, 'absents' => [53, 58]],
    ['id' => 20, 'module_id' => 4, 'nom' => 'Réseaux locaux', 'poids' => 1, 'absents' => []],
    ['id' => 30, 'module_id' => 5, 'nom' => 'Comptabilité générale', 'poids' => 0.5, 'absents' => []],
    ['id' => 31, 'module_id' => 5, 'nom' => 'Comptabilité analytique', 'poids' => 0.5, 'absents' => [72]],
];

$etudiants = array_map(
    fn ($e) => array_combine(['id', 'code', 'nom', 'prenom', 'filiere_id'], $e),
    [
        [50, 'E0050', 'Alaoui', 'Salma', 2],
        [51, 'E0051', 'Amrani', 'Youssef', 2],
        [52, 'E0052', 'Benali', 'Imane', 2],
        [53, 'E0053', 'Berrada', 'Omar', 2],
        [54, 'E0054', 'Chraibi', 'Nadia', 2],
        [55, 'E0055', 'El Fassi', 'Mehdi', 2],
        [56, 'E0056', 'Haddad', 'Sara', 2],
        [57, 'E0057', 'Idrissi', 'Karim', 2],
        [58, 'E0058', 'Lahlou', 'Hajar', 2],
        [59, 'E0059', 'Mansouri', 'Anas', 2],
        [60, 'E0060', 'Naciri', 'Kenza', 2],
        [61, 'E0061', 'Tazi', 'Reda', 2],
        [70, 'E0070', 'Bennani', 'Lina', 1],
        [71, 'E0071', 'Daoudi', 'Hamza', 1],
        [72, 'E0072', 'Filali', 'Meryem', 1],
        [73, 'E0073', 'Kabbaj', 'Adam', 1],
    ]
);

// Ce que chaque prof enseigne. user_id = id Keycloak du prof (« sub » dans le token).
// elm_id = null : le prof a tout le module.
$affectations = [
    ['user_id' => 'test-user-123', 'academic_year_id' => 1, 'module_id' => 3, 'elm_id' => 10],   // Algorithmique seulement
    ['user_id' => 'test-user-123', 'academic_year_id' => 1, 'module_id' => 4, 'elm_id' => null], // tout Réseaux (saisie fermée)
    ['user_id' => 'test-user-123', 'academic_year_id' => 1, 'module_id' => 5, 'elm_id' => null], // tout Comptabilité
];

// ---------------------------------------------------------------------------
// Pour les listes de la page de saisie (appelées par le front-end)
// ---------------------------------------------------------------------------

// années universitaires
Route::get('annees', fn () => response()->json($annees));

// filières
Route::get('filieres', fn () => response()->json($filieres));

// modules d'une filière
Route::get('filieres/{filiereId}/modules', fn (int $filiereId) => response()->json(
    collect($modules)->where('filiere_id', $filiereId)
        ->map(fn ($m) => ['id' => $m['id'], 'nom' => $m['nom']])->values()
))->whereNumber('filiereId');

// éléments d'un module
Route::get('modules/{moduleId}/elements', fn (int $moduleId) => response()->json(
    collect($elements)->where('module_id', $moduleId)
        ->map(fn ($e) => ['id' => $e['id'], 'nom' => $e['nom']])->values()
))->whereNumber('moduleId');

// tous les étudiants
Route::get('etudiants', fn () => response()->json($etudiants));

// étudiants d'une filière inscrits à un élément (tableau de saisie)
Route::get('inscriptions', function (Request $r) use ($etudiants, $elements) {
    $r->validate([
        'filiere_id'       => 'required|integer',
        'elm_id'           => 'required|integer',
        'academic_year_id' => 'required|integer',
    ]);

    $element = collect($elements)->firstWhere('id', $r->integer('elm_id'));

    if (! $element || $r->integer('academic_year_id') !== 1) {
        return response()->json([]);
    }

    return response()->json(
        collect($etudiants)->where('filiere_id', $r->integer('filiere_id'))
            ->whereNotIn('id', $element['absents'])->values()
    );
});

// éléments auxquels un étudiant est inscrit (saisie pour un seul étudiant)
Route::get('etudiants/{etudiantId}/inscriptions', function (Request $r, int $etudiantId) use ($etudiants, $modules, $elements) {
    $r->validate(['academic_year_id' => 'required|integer']);

    $etudiant = collect($etudiants)->firstWhere('id', $etudiantId);
    abort_if($etudiant === null, 404, 'Étudiant inconnu.');

    if ($r->integer('academic_year_id') !== 1) {
        return response()->json([]);
    }

    $sesModules = collect($modules)->where('filiere_id', $etudiant['filiere_id'])->keyBy('id');

    return response()->json(
        collect($elements)
            ->filter(fn ($e) => $sesModules->has($e['module_id']) && ! in_array($etudiantId, $e['absents']))
            ->map(fn ($e) => [
                'filiere_id'  => $etudiant['filiere_id'],
                'module_id'   => $e['module_id'],
                'module_nom'  => $sesModules[$e['module_id']]['nom'],
                'elm_id'      => $e['id'],
                'element_nom' => $e['nom'],
            ])->values()
    );
})->whereNumber('etudiantId');

// ---------------------------------------------------------------------------
// Pour l'API des notes (affectations, poids, périodes, pénalités)
// ---------------------------------------------------------------------------

// ce qu'un prof enseigne pendant une année
Route::get('enseignants/{userId}/affectations', function (Request $r, string $userId) use ($affectations) {
    $r->validate(['academic_year_id' => 'required|integer']);

    return response()->json(
        collect($affectations)->where('user_id', $userId)
            ->where('academic_year_id', $r->integer('academic_year_id'))
            ->map(fn ($a) => ['module_id' => $a['module_id'], 'elm_id' => $a['elm_id']])->values()
    );
});

// poids des éléments d'un module
Route::get('poids', fn (Request $r) => response()->json([
    'module_id' => $r->integer('module_id'),
    'elements'  => collect($elements)->where('module_id', $r->integer('module_id'))
        ->map(fn ($e) => ['elm_id' => $e['id'], 'poids' => $e['poids']])->values(),
]));

// périodes de saisie des éléments d'un module
Route::get('modules/{moduleId}/periodes', function (int $moduleId) use ($modules, $elements) {
    $module = collect($modules)->firstWhere('id', $moduleId);

    $periode = $module && $module['ouvert']
        ? [
            'periode'    => 'S1',
            'date_debut' => now()->subDays(10)->toDateString(),
            'date_fin'   => now()->addDays(10)->toDateString(),
        ]
        : [
            'periode'    => 'S2',
            'date_debut' => now()->addMonths(4)->toDateString(),
            'date_fin'   => now()->addMonths(5)->toDateString(),
        ];

    return response()->json(
        collect($elements)->where('module_id', $moduleId)
            ->map(fn ($e) => ['elm_id' => $e['id']] + $periode)->values()
    );
})->whereNumber('moduleId');

// pénalité de 1 sur l'élément 10, 0 ailleurs
Route::get('penalites', fn (Request $r) => response()->json([
    'penalite' => $r->integer('elm_id') === 10 ? 1 : 0,
]));
