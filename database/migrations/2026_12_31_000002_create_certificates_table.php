<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_list_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64)->unique();
            $table->string('number', 64)->unique();
            $table->string('full_name');
            $table->text('title')->nullable();
            $table->string('issued_on')->nullable(); // texte, ex. « 26 décembre 2026 »
            $table->boolean('is_revoked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
