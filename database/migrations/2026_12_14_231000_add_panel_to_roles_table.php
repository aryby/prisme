<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('panel')->default('reviewer');
        });

        DB::table('roles')->where('name', 'admin')->update(['panel' => 'admin']);
        DB::table('roles')->where('name', 'author')->update(['panel' => 'author']);
        DB::table('roles')->where('name', 'reviewer')->update(['panel' => 'reviewer']);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn('panel');
        });
    }
};
