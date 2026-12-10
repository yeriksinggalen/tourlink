<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partnerships', function (Blueprint $table) {
            $table->string('pks_path')->nullable()->after('agreement_path');
            $table->string('mou_number', 100)->nullable()->after('title');
            $table->string('pks_number', 100)->nullable()->after('mou_number');
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->string('pks_path')->nullable()->after('outcome_summary');
            $table->string('poster_path')->nullable()->after('pks_path');
        });

        Schema::table('meetings', function (Blueprint $table) {
            $table->string('minutes_file_path')->nullable()->after('decisions_summary');
            $table->string('attendance_file_path')->nullable()->after('minutes_file_path');
        });

        Schema::table('communications', function (Blueprint $table) {
            $table->string('attachment_path')->nullable()->after('body');
        });

        Schema::table('assessments', function (Blueprint $table) {
            $table->string('evidence_path')->nullable()->after('summary_notes');
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('stakeholder_id')->nullable()->constrained('stakeholders')->nullOnDelete();
            $table->foreignId('partnership_id')->nullable()->constrained('partnerships')->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('meeting_id')->nullable()->constrained('meetings')->nullOnDelete();
            $table->foreignId('policy_id')->nullable()->constrained('policies')->nullOnDelete();
            $table->string('category', 50); // mou, pks, poster, notulensi, kebijakan, bukti_kegiatan, lainnya
            $table->string('document_number', 120)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('document_date')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');

        Schema::table('assessments', function (Blueprint $table) {
            $table->dropColumn('evidence_path');
        });
        Schema::table('communications', function (Blueprint $table) {
            $table->dropColumn('attachment_path');
        });
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn(['minutes_file_path', 'attendance_file_path']);
        });
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn(['pks_path', 'poster_path']);
        });
        Schema::table('partnerships', function (Blueprint $table) {
            $table->dropColumn(['pks_path', 'mou_number', 'pks_number']);
        });
    }
};
