<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->text('full_description')->nullable();
            $table->json('tech_stack')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('live_url')->nullable();
            $table->string('repo_url')->nullable();
            $table->string('status')->default('live');
            $table->boolean('featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            // Visitors only see active projects that aren't archived (Project::visibleToPublic).
            $table->index(['featured', 'status']);
            // Lists are sorted by this, and then by id (Project::inDisplayOrder).
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
