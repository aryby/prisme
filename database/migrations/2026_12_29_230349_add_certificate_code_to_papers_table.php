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
    Schema::table('papers', function (Blueprint $table) {
        $table->string('certificate_code', 100)
            ->nullable()
            ->unique()
            ->after('certificate_path');
    });
}

public function down(): void
{
    Schema::table('papers', function (Blueprint $table) {
        $table->dropUnique(['certificate_code']);
        $table->dropColumn('certificate_code');
    });
}
};
