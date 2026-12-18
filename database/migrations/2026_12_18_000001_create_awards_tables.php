<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('title', 500);
            $table->boolean('winner')->default(false);
            $table->timestamps();

            $table->index('winner');
            $table->index('year');
        });

        Schema::create('producers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('normalized_name')->unique();
            $table->timestamps();
        });

        Schema::create('movie_producer', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movie_id')->constrained('movies')->cascadeOnDelete();
            $table->foreignId('producer_id')->constrained('producers')->cascadeOnDelete();
            $table->unique(['movie_id', 'producer_id']);
        });

        Schema::create('award_data_meta', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_producer');
        Schema::dropIfExists('producers');
        Schema::dropIfExists('movies');
        Schema::dropIfExists('award_data_meta');
    }
};
