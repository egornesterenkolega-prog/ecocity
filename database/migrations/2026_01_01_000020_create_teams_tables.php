<?php

use App\Enums\JoinRequestStatus;
use App\Enums\LeaveReason;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            // Название хранится уже «схлопнутым» (без повторяющихся пробелов).
            $table->string('name', 50);
            $table->text('description')->nullable();
            $table->dateTime('disbanded_at')->nullable()->index();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            // MySQL не поддерживает частичные уникальные индексы -> генерируемый столбец:
            // для нерасформированных команд = name, для расформированных = NULL (NULL в UNIQUE не конфликтуют).
            // Сравнение регистронезависимое благодаря collation utf8mb4_unicode_ci.
            $table->string('active_name_key', 50)->nullable()
                ->storedAs('CASE WHEN disbanded_at IS NULL THEN name ELSE NULL END')->unique();
            $table->index('name');
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->boolean('is_captain')->default(false);
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable();
            $table->enum('leave_reason', array_column(LeaveReason::cases(), 'value'))->nullable();
            // не более одного АКТИВНОГО членства пользователя
            $table->unsignedBigInteger('active_user_key')->nullable()
                ->storedAs('CASE WHEN left_at IS NULL THEN user_id ELSE NULL END')->unique();
            // не более одного капитана в команде
            $table->unsignedBigInteger('captain_team_key')->nullable()
                ->storedAs('CASE WHEN left_at IS NULL AND is_captain = 1 THEN team_id ELSE NULL END')->unique();
            $table->index(['team_id', 'left_at']);
            $table->index(['user_id', 'left_at']);
        });
        DB::statement('ALTER TABLE team_members ADD CONSTRAINT chk_team_members_left CHECK (left_at IS NULL OR left_at >= joined_at)');

        Schema::create('team_join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnUpdate()->restrictOnDelete();
            $table->enum('status', array_column(JoinRequestStatus::cases(), 'value'))->default(JoinRequestStatus::Pending->value);
            $table->string('comment', 500)->nullable();          // комментарий капитана
            $table->foreignId('decided_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            // не более одной заявки «На рассмотрении» от пользователя в команду
            $table->string('pending_key', 40)->nullable()
                ->storedAs("CASE WHEN status = 'pending' THEN CONCAT(team_id, ':', user_id) ELSE NULL END")->unique();
            $table->index(['team_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'team_id', 'decided_at']);
        });

        Schema::create('team_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->char('token_hash', 64)->unique();             // SHA-256 токена; сам токен не хранится
            $table->dateTime('expires_at');
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedSmallInteger('uses_count')->default(0);
            $table->dateTime('revoked_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->index(['team_id', 'created_at']);
        });
        DB::statement('ALTER TABLE team_invites ADD CONSTRAINT chk_invites_uses CHECK (uses_count <= max_uses AND max_uses > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invites');
        Schema::dropIfExists('team_join_requests');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
