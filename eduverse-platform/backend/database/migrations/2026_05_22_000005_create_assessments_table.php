<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('source_file_id')->nullable()->constrained('uploaded_files')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('question_mode')->default('mixed');
            $table->string('status')->default('draft');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->decimal('total_points', 6, 2)->default(0);
            $table->json('ai_metadata')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('assessments');
    }
};
