<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notes_history', function (Blueprint $table) {
            $table->id();
            
        $table->unsignedBigInteger('etudiant_id');
        $table->unsignedBigInteger('elm_id');
        $table->unsignedBigInteger('module_id');
        $table->unsignedBigInteger('filiere_id');
        $table->unsignedBigInteger('academic_year_id');

        $table->string('user_id');                  // id Keycloak (UUID texte)
        $table->unsignedTinyInteger('session');     // 1 = normale, 2 = rattrapage...
        $table->decimal('note', 6, 3);
        $table->decimal('penalite', 6, 3)->default(0);
        $table->char('hmac', 64)->nullable(); // SHA-256 en hex = 64 caractères
        $table->timestamps();

        $table->index(['etudiant_id', 'elm_id', 'academic_year_id','module_id','filiere_id'], 'nh_lookup_idx');
           
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notes_history');
    }
};
