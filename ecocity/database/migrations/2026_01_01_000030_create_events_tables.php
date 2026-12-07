<?php

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->foreignId('direction_id')->constrained('directions')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('description');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('address', 255);
            $table->unsignedSmallInteger('capacity');
            $table->dateTime('registration_starts_at');
            $table->dateTime('registration_ends_at');
            $table->enum('status', array_column(EventStatus::cases(), 'value'))->default(EventStatus::Draft->value);
            $table->text('cancel_reason')->nullable();
            $table->string('image', 100)->nullable();             // базовое имя файла (без расширения и суффикса)
            $table->unsignedInteger('version')->default(1);       // оптимистическая блокировка
            $table->foreignId('created_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index('status');
            $table->index('starts_at');
            $table->index('ends_at');
            $table->index('registration_ends_at');
            $table->index(['status', 'starts_at']);
            $table->index('title');
        });
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_capacity CHECK (capacity > 0)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_dates CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_reg_dates CHECK (registration_ends_at >= registration_starts_at)');

        Schema::create('event_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('from_status', array_column(EventStatus::cases(), 'value'))->nullable();
            $table->enum('to_status', array_column(EventStatus::cases(), 'value'));
            $table->foreignId('changed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete(); // NULL = «Система»
            $table->text('comment')->nullable();
            $table->dateTime('created_at');
            $table->index(['event_id', 'created_at']);
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('team_id')->constrained('teams')->restrictOnUpdate()->restrictOnDelete();
            $table->enum('status', array_column(RegistrationStatus::cases(), 'value'));
            // Осознанная денормализация (см. decisions.md): число людей в регистрации.
            // Для confirmed = число строк registration_members; для waitlist — текущий размер команды.
            $table->unsignedSmallInteger('members_count');
            $table->foreignId('registered_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('queued_at')->nullable();      // момент постановки в лист ожидания (FIFO)
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            // не более одной ДЕЙСТВУЮЩЕЙ регистрации команды на мероприятие
            $table->string('active_key', 40)->nullable()
                ->storedAs("CASE WHEN status IN ('confirmed','waitlist') THEN CONCAT(event_id, ':', team_id) ELSE NULL END")->unique();
            $table->index(['event_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index(['event_id', 'status', 'queued_at']);
        });
        DB::statement('ALTER TABLE event_registrations ADD CONSTRAINT chk_registrations_members CHECK (members_count > 0)');

        Schema::create('registration_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('event_registrations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->boolean('attended')->nullable();         // NULL — отметка не ставилась
            $table->unique(['registration_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_members');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('event_status_history');
        Schema::dropIfExists('events');
    }
};
