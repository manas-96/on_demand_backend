<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Providers are companies (with technicians) or individuals (one person doing the jobs), and upload
     * verification documents at registration. Existing providers are companies.
     */
    public function up(): void
    {
        Schema::table('provider_profiles', function (Blueprint $table) {
            $table->string('provider_type', 20)->default('company')->after('user_id')->index();
        });

        Schema::create('provider_documents', function (Blueprint $table) {
            $table->id();
            // Documents are verification records: keep them if the profile is removed (no cascade).
            $table->foreignId('provider_profile_id')->constrained('provider_profiles')->restrictOnDelete();
            $table->string('type', 40);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->timestamps();

            $table->index(['provider_profile_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_documents');

        Schema::table('provider_profiles', function (Blueprint $table) {
            $table->dropIndex(['provider_type']);
            $table->dropColumn('provider_type');
        });
    }
};
