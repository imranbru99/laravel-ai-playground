<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('category', 60)->index();
            $table->string('title', 180);
            $table->longText('body');
            $table->json('variables')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['category', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_templates');
    }
};
