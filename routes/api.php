<?php

use App\Http\Controllers\CalculNoteController;
use App\Http\Controllers\NotesHistoryController;
use App\Http\Middleware\ExtractUserFromToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(ExtractUserFromToken::class)
    ->prefix('notes')->name('notes.')->group(function () {
        // saisie et historique
        Route::get('history', [NotesHistoryController::class, 'index'])->name('history');
        Route::post('/', [NotesHistoryController::class, 'store'])->name('store');
        Route::get('history/{notesHistory}', [NotesHistoryController::class, 'show'])->name('history.show');
        Route::delete('history/{notesHistory}', [NotesHistoryController::class, 'destroy'])->name('history.destroy');
        Route::get('etudiants/{etudiantId}/modules/{moduleId}/moyenne', [CalculNoteController::class, 'module'])
            ->whereNumber(['etudiantId', 'moduleId'])->name('moyenne.show');
        Route::post('etudiants/{etudiantId}/modules/{moduleId}/moyenne', [CalculNoteController::class, 'store'])
            ->whereNumber(['etudiantId', 'moduleId'])->name('moyenne.store');
    });

// fausses API pour les tests, en local seulement
if (app()->environment('local')) {
    Route::prefix('fake')->group(base_path('routes/fake.php'));
}

