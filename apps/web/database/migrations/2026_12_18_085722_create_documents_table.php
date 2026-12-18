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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained('research_projects')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->string('original_filename');
            $table->string('storage_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('file_size');
            $table->string('checksum', 64);
            $table->unsignedInteger('page_count')->default(0);
            $table->string('language', 5)->nullable();
            $table->string('processing_status')->default('uploaded');
            $table->json('metadata')->nullable();
            $table->text('processing_error')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['project_id', 'processing_status']);
            $table->unique(['project_id', 'checksum']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
