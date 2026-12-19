<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: existing books keep every value they have today.
 * Each existing book becomes 1 total copy / 1 available copy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('isbn', 20)->nullable()->unique();
            $table->string('publisher')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->index('year');
            $table->index('author');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['year']);
            $table->dropIndex(['author']);
            $table->dropUnique(['isbn']);
            $table->dropColumn(['isbn', 'publisher', 'description', 'total_copies', 'available_copies']);
        });
    }
};
