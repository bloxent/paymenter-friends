<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_friends_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 40)->nullable();
            $table->boolean('is_partner')->default(false);
            $table->boolean('is_on')->default(true);
            $table->decimal('percent', 5, 2)->nullable();
            $table->unsignedSmallInteger('bills')->nullable();
            $table->unsignedInteger('visits')->default(0);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_friends_people', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('link_id')->constrained('ext_bloxent_friends_links')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->boolean('is_cleared')->default(false);
            $table->timestamps();
        });
        Schema::create('ext_bloxent_friends_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('currency_code', 3);
            $table->decimal('amount', 17, 2);
            $table->text('where')->nullable();
            $table->string('state', 20)->default('asked');
            $table->string('note', 500)->nullable();
            $table->dateTime('done_at')->nullable();
            $table->timestamps();
        });
        Schema::create('ext_bloxent_friends_earnings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('person_id')->constrained('ext_bloxent_friends_people')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('payout_id')->nullable()->constrained('ext_bloxent_friends_payouts')->nullOnDelete();
            $table->string('side', 10);
            $table->string('currency_code', 3);
            $table->decimal('percent', 5, 2);
            $table->decimal('amount', 17, 2);
            $table->string('state', 20)->default('waiting');
            $table->dateTime('due_at');
            $table->timestamps();
            $table->unique(['invoice_id', 'side']);
            $table->index(['state', 'due_at']);
        });
    }

    public function down(): void
    {
        foreach (['earnings', 'payouts', 'people', 'links'] as $one) {
            Schema::dropIfExists("ext_bloxent_friends_$one");
        }
    }
};
