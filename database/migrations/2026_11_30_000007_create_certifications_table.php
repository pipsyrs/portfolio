<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('issuer');
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->string('credential_id', 100)->nullable();
            $table->string('credential_url')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();

            $table->index('issue_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certifications');
    }
};
