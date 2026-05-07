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
        Schema::create('relationship_qnas', function (Blueprint $table) {
            $table->id();
            $table->string('relationship_type', 20); // monogami | poligami
            $table->string('phase', 20); // sebelum | selepas
            $table->string('locale', 10)->default('ms');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('question', 255);
            $table->longText('answer');
            $table->timestamps();

            $table->index(['relationship_type', 'phase', 'locale'], 'relationship_qnas_type_phase_locale_idx');
            $table->unique(['relationship_type', 'phase', 'locale', 'question'], 'relationship_qnas_unique_question');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relationship_qnas');
    }
};

