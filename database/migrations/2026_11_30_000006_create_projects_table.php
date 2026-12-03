<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 200)->nullable();
            $table->longText('description')->nullable();
            $table->string('status', 16)->default('draft')->index();
            $table->boolean('is_featured')->default(false);
            $table->string('thumbnail_path')->nullable();
            $table->string('category', 32)->index();
            $table->string('client')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('live_url')->nullable();
            $table->string('repository_url')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('updated_at');
        });

        Schema::create('project_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('project_tech_stack', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tech_stack_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'tech_stack_id']);
        });

        Schema::create('infra_tool_project', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('infra_tool_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'infra_tool_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('infra_tool_project');
        Schema::dropIfExists('project_tech_stack');
        Schema::dropIfExists('project_images');
        Schema::dropIfExists('projects');
    }
};
