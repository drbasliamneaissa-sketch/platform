<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_guides', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 40)->index(); // knee, spine, shoulder, metabolic_joint
            $table->string('slug_ar')->unique();
            $table->string('slug_fr')->unique();
            $table->string('title_ar');
            $table->string('title_fr');
            $table->text('direct_answer_ar');
            $table->text('direct_answer_fr');
            $table->longText('body_ar');
            $table->longText('body_fr');
            $table->string('meta_description_ar', 255)->nullable();
            $table->string('meta_description_fr', 255)->nullable();
            $table->date('last_reviewed_at')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_guides');
    }
};
