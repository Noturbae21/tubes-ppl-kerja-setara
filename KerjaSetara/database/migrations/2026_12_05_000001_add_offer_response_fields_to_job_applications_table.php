<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('job_applications', 'decline_reason')) {
                $table->text('decline_reason')->nullable()->after('cancellation_reason');
            }
            if (! Schema::hasColumn('job_applications', 'responded_at')) {
                $table->timestamp('responded_at')->nullable()->after('decline_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('job_applications', 'decline_reason')) {
                $columns[] = 'decline_reason';
            }
            if (Schema::hasColumn('job_applications', 'responded_at')) {
                $columns[] = 'responded_at';
            }
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
