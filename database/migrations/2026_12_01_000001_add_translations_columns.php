<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Translated copies of public text: {"id": {"title": "…"}}. Base columns keep the default language.
return new class extends Migration
{
    private const TABLES = ['profiles', 'services', 'projects', 'careers', 'certifications', 'specialists'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->json('translations')->nullable());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('translations'));
        }
    }
};
