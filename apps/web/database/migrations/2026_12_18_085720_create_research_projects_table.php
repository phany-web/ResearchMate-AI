<?php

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
        Schema::create('research_projects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('topic')->nullable();
            $table->text('objectives')->nullable();
            $table->text('research_questions')->nullable();
            $table->string('methodology')->nullable();
            $table->string('language', 5)->default('en');
            $table->string('status')->default('draft');
            $table->string('visibility')->default('private');
            $table->boolean('cloud_processing_allowed')->default(false);
            $table->date('start_date')->nullable();
            $table->date('deadline')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['owner_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('research_projects');
    }
};
