<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->text('description');
            $table->string('placeholder_image', 100);   // файл-заглушка в public/img/events
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directions');
    }
};
