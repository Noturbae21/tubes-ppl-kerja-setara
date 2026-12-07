<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('application_documents')->nullable()->after('resume_file');
        });

        Schema::table('job_applications', function (Blueprint $table) {
            $table->string('resume_document_path')->nullable()->after('resume_name');
        });

        DB::table('users')
            ->whereNotNull('resume_file')
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    if ($user->resume_file === '') {
                        continue;
                    }

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'application_documents' => json_encode([[
                                'type' => 'cv',
                                'name' => basename($user->resume_file),
                                'path' => $user->resume_file,
                            ]], JSON_THROW_ON_ERROR),
                        ]);
                }
            });

        DB::table('job_applications')
            ->whereNull('resume_document_path')
            ->orderBy('id')
            ->chunkById(100, function ($applications): void {
                foreach ($applications as $application) {
                    $resumePath = DB::table('users')
                        ->where('id', $application->user_id)
                        ->value('resume_file');

                    if (is_string($resumePath) && $resumePath !== '') {
                        DB::table('job_applications')
                            ->where('id', $application->id)
                            ->update(['resume_document_path' => $resumePath]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn('resume_document_path');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('application_documents');
        });
    }
};
