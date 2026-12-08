<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $table) {
            $table->boolean('correction_enabled')->default(false)->after('status');
        });

        Schema::create('paper_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->longText('abstract');
            $table->string('keywords');
            $table->string('track');
            $table->string('submission_option')->nullable();
            $table->string('affiliation')->nullable();
            $table->string('country')->nullable();
            $table->string('phone')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_disk')->nullable();
            $table->string('docx_file_path')->nullable();
            $table->string('docx_file_disk')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_corrections');

        Schema::table('papers', function (Blueprint $table) {
            $table->dropColumn('correction_enabled');
        });
    }
};
