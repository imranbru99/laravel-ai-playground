<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->json('value')->nullable();
            $table->string('group', 50)->default('general')->index();
            $table->timestamps();
        });

        Schema::create('budget_buckets', function (Blueprint $table): void {
            $table->id();
            $table->string('period_key', 64)->unique();
            $table->decimal('reserved_usd', 12, 8)->default('0.00000000');
            $table->decimal('spent_usd', 12, 8)->default('0.00000000');
            $table->timestamp('cap_alerted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_buckets');
        Schema::dropIfExists('settings');
    }
};
