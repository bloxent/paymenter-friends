<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_friends_steps', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 60);
            $table->unsignedInteger('friends')->unique();
            $table->decimal('percent', 5, 2)->nullable();
            $table->decimal('gift', 17, 2)->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_friends_reached', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('step_id')->constrained('ext_bloxent_friends_steps')->cascadeOnDelete();
            $table->foreignId('link_id')->constrained('ext_bloxent_friends_links')->cascadeOnDelete();
            // As it was on that day: a step that is changed later takes nothing back.
            $table->unsignedInteger('friends');
            $table->decimal('gift', 17, 2)->default(0);
            $table->string('currency_code', 3);
            $table->boolean('is_back')->default(false);
            $table->timestamps();
            $table->unique(['step_id', 'link_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_friends_reached');
        Schema::dropIfExists('ext_bloxent_friends_steps');
    }
};
