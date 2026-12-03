<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tech_stacks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type', 32)->index();
            $table->string('color', 7)->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('infra_tools', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category', 32)->index();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('specialists', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description', 255)->nullable();
            $table->string('icon', 32)->default('target');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialists');
        Schema::dropIfExists('infra_tools');
        Schema::dropIfExists('tech_stacks');
    }
};
