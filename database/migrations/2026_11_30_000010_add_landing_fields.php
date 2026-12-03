<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fields shown on the landing page that previously only existed as static copy there.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('availability', 120)->nullable()->after('years_experience');
            $table->string('stat_projects', 16)->nullable()->after('availability');
            $table->string('stat_clients', 16)->nullable()->after('stat_projects');
            $table->string('stat_uptime', 16)->nullable()->after('stat_clients');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('role', 120)->nullable()->after('client');
        });

        Schema::table('certifications', function (Blueprint $table) {
            $table->string('description', 500)->nullable()->after('issuer');
            $table->json('skills')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('certifications', fn (Blueprint $table) => $table->dropColumn(['description', 'skills']));
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('role'));
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn(['availability', 'stat_projects', 'stat_clients', 'stat_uptime']));
    }
};
