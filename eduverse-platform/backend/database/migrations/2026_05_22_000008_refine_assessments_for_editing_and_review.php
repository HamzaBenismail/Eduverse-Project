<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('assessment_uploaded_file', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_file_id')->constrained('uploaded_files')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['assessment_id', 'uploaded_file_id']);
        });

        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->string('grading_status')->default('temp')->after('status');
            $table->timestamp('finalized_at')->nullable()->after('submitted_at');
            $table->foreignId('finalized_by')->nullable()->after('finalized_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('assessment_answers', function (Blueprint $table) {
            $table->boolean('teacher_adjusted')->default(false)->after('grading_metadata');
        });
    }

    public function down()
    {
        Schema::table('assessment_answers', function (Blueprint $table) {
            $table->dropColumn('teacher_adjusted');
        });

        Schema::table('assessment_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('finalized_by');
            $table->dropColumn(['grading_status', 'finalized_at']);
        });

        Schema::dropIfExists('assessment_uploaded_file');
    }
};
