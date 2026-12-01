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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'skills')) {
                $table->json('skills')->nullable()->after('bio');
            }
        });

        Schema::table('job_vacancies', function (Blueprint $table) {
            if (! Schema::hasColumn('job_vacancies', 'qualifications')) {
                $table->text('qualifications')->nullable()->after('description');
            }
            if (! Schema::hasColumn('job_vacancies', 'required_skills')) {
                $table->json('required_skills')->nullable()->after('accessibility_tags');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'skills')) {
                $table->dropColumn('skills');
            }
        });

        Schema::table('job_vacancies', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('job_vacancies', 'qualifications')) {
                $columns[] = 'qualifications';
            }
            if (Schema::hasColumn('job_vacancies', 'required_skills')) {
                $columns[] = 'required_skills';
            }
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
