<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lhstp_versions', function (Blueprint $table) {
            $table->string('reference_subject_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lhstp_versions', function (Blueprint $table) {
            $table->dropColumn('reference_subject_snapshot');
        });
    }
};
