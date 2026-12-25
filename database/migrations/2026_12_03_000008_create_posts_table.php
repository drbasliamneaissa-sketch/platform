<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('category', 40)->index();
            $table->string('cover_image')->nullable();
            $table->string('title_ar');
            $table->string('title_fr');
            $table->string('title_en');
            $table->string('slug_ar')->unique();
            $table->string('slug_fr')->unique();
            $table->string('slug_en')->unique();
            $table->text('excerpt_ar')->nullable();
            $table->text('excerpt_fr')->nullable();
            $table->text('excerpt_en')->nullable();
            $table->longText('body_ar');
            $table->longText('body_fr');
            $table->longText('body_en');
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
