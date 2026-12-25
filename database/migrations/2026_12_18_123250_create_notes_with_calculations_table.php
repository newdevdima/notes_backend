<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes_with_calculations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('etudiant_id');
            $table->unsignedBigInteger('filiere_id');
            $table->unsignedBigInteger('module_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->unsignedTinyInteger('session');
            $table->decimal('note_pre_penal', 6, 3);
            $table->decimal('note', 6, 3);
            $table->timestamps();

            // une seule ligne par étudiant, module, année et session
            $table->unique(['etudiant_id', 'module_id', 'academic_year_id', 'session'], 'nwc_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes_with_calculations');
    }
};