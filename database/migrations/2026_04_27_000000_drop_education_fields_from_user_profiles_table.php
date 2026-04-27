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
        Schema::table('user_profiles', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('user_profiles', 'education_level') ? 'education_level' : null,
                Schema::hasColumn('user_profiles', 'institution_name') ? 'institution_name' : null,
                Schema::hasColumn('user_profiles', 'career') ? 'career' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('user_profiles', 'education_level')) {
                $table->string('education_level')->nullable()->after('longitude');
            }

            if (!Schema::hasColumn('user_profiles', 'institution_name')) {
                $table->string('institution_name')->nullable()->after('education_level');
            }

            if (!Schema::hasColumn('user_profiles', 'career')) {
                $table->string('career')->nullable()->after('institution_name');
            }
        });
    }
};
