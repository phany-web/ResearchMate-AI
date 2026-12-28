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
        Schema::create('document_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_version_id')->constrained('document_versions')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->longText('extracted_text')->nullable();
            $table->string('extraction_method')->nullable();
            $table->decimal('ocr_confidence', 5, 2)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['document_version_id', 'page_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_pages');
    }
};
