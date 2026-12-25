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
        Schema::create('last_elm_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notes_history_id')
                ->unique()
                ->constrained('notes_history')
                ->restrictOnDelete();   // ton destroy() rebranche ou supprime la note avant
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('last_elm_notes');
    }
    
};
