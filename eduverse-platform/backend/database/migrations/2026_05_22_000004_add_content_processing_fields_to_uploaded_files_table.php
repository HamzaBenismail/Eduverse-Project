<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('uploaded_files', function (Blueprint $table) {
            $table->longText('extracted_text')->nullable()->after('status');
            $table->json('extraction_metadata')->nullable()->after('extracted_text');
            $table->timestamp('extracted_at')->nullable()->after('extraction_metadata');
            $table->string('notes_title')->nullable()->after('extracted_at');
            $table->longText('notes_markdown')->nullable()->after('notes_title');
            $table->json('notes_metadata')->nullable()->after('notes_markdown');
            $table->timestamp('notes_generated_at')->nullable()->after('notes_metadata');
            $table->text('processing_error')->nullable()->after('notes_generated_at');
        });
    }

    public function down()
    {
        Schema::table('uploaded_files', function (Blueprint $table) {
            $table->dropColumn([
                'extracted_text',
                'extraction_metadata',
                'extracted_at',
                'notes_title',
                'notes_markdown',
                'notes_metadata',
                'notes_generated_at',
                'processing_error',
            ]);
        });
    }
};
