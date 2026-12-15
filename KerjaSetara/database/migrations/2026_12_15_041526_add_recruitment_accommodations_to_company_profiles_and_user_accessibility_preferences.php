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
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->json('recruitment_accommodations')->nullable();
        });

        Schema::table('user_accessibility_preferences', function (Blueprint $table) {
            $table->json('recruitment_accommodations')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn('recruitment_accommodations');
        });

        Schema::table('user_accessibility_preferences', function (Blueprint $table) {
            $table->dropColumn('recruitment_accommodations');
        });
    }
};
