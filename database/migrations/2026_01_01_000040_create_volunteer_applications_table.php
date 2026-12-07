<?php

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Enums\VolunteerApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 191)->index();
            $table->string('phone', 16);
            $table->enum('format', array_column(ParticipationFormat::cases(), 'value'));
            $table->string('team_name', 50)->nullable();
            $table->foreignId('direction_id')->constrained('directions')->cascadeOnUpdate()->restrictOnDelete();
            // SET: допустимые «удобные времена» (одно или несколько значений)
            $table->set('time_slots', array_column(TimeSlot::cases(), 'value'));
            $table->string('comment', 1000)->nullable();
            $table->boolean('consent');
            $table->enum('status', array_column(VolunteerApplicationStatus::cases(), 'value'))
                ->default(VolunteerApplicationStatus::Pending->value);
            $table->string('reject_reason', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete(); // созданный пользователь
            $table->string('ip', 45)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            // не более одной заявки «На рассмотрении» на один email
            $table->string('pending_email_key', 191)->nullable()
                ->storedAs("CASE WHEN status = 'pending' THEN email ELSE NULL END")->unique();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_applications');
    }
};
