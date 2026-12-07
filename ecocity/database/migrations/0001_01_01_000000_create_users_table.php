<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 191)->unique();        // хранится в нижнем регистре; collation *_ci — доп. защита
            $table->string('phone', 16)->unique();         // нормализованный +7XXXXXXXXXX
            $table->string('password');
            $table->enum('role', array_column(UserRole::cases(), 'value'))->default(UserRole::User->value)->index();
            $table->boolean('is_blocked')->default(false)->index();
            $table->string('blocked_reason', 500)->nullable();
            $table->dateTime('blocked_at')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->dateTime('created_at')->nullable()->index();
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
