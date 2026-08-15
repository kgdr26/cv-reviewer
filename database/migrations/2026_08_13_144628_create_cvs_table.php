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
        Schema::create('cvs', function (Blueprint $table) {
            $table->id('cvs_id');

            $table->string('cvs_file_name');
            $table->string('cvs_file_path');

            $table->string('cvs_candidate_name')->nullable();

            $table->text('cvs_summary')->nullable();

            $table->json('cvs_skills')->nullable();
            $table->json('cvs_experience')->nullable();
            $table->json('cvs_education')->nullable();
            $table->json('cvs_recommended_jobs')->nullable();

            $table->longText('cvs_ai_response')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cvs');
    }
};
