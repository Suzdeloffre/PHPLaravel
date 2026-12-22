<?php

use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Game::class)->nullable()->constrained()->nullOnDelete();
            $table->string('game_label')->nullable();
            $table->uuid('series_id')->nullable()->index();
            $table->string('title');
            $table->text('description');
            $table->string('type');
            $table->string('city')->index();
            $table->string('address')->nullable();
            $table->string('acceptance_mode')->nullable();
            $table->unsignedInteger('min_players')->nullable();
            $table->unsignedInteger('max_players')->nullable();
            $table->string('status')->default('open');
            $table->boolean('registrations_closed')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
