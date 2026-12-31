<?php

use App\Models\Certificate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_key')->unique();
            $table->timestamps();
        });

        Schema::create('author_certificate', function (Blueprint $table) {
            $table->foreignId('certificate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['certificate_id', 'author_id']);
        });

        // Attestations déjà importées
        Certificate::query()->eachById(fn (Certificate $c) => $c->syncAuthors());
    }

    public function down(): void
    {
        Schema::dropIfExists('author_certificate');
        Schema::dropIfExists('authors');
    }
};
