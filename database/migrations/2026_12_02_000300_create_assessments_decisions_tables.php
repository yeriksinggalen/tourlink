<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicators', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->string('module_group', 40)->default('KPI'); // KPI, TBL, CHSE, GOVERNANCE
            $table->string('dimension', 60); // People, Planet, Profit, Cleanliness, Health, Safety, Environment, LocalSupply, Coordination, Trust, Effectiveness, Output, etc.
            $table->string('unit', 40)->default('skor');
            $table->decimal('target', 10, 2)->default(80);
            $table->decimal('weight', 8, 4)->default(1);
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('stakeholder_id')->constrained('stakeholders')->restrictOnDelete();
            $table->foreignId('assessor_id')->constrained('users')->restrictOnDelete();
            $table->string('assessment_type', 40)->default('COMPREHENSIVE'); // KPI, TBL, CHSE, COMPREHENSIVE
            $table->string('period', 40);
            $table->string('status', 30)->default('draft'); // draft, submitted, verified
            $table->text('summary_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('assessment_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('indicator_id')->constrained('indicators')->restrictOnDelete();
            $table->decimal('observed_value', 12, 2)->default(0);
            $table->decimal('normalized_score', 6, 2)->default(0); // 0-100
            $table->decimal('target_snapshot', 10, 2)->default(80);
            $table->decimal('weight_snapshot', 8, 4)->default(1);
            $table->string('evidence_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'indicator_id']);
        });

        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('decided_by')->constrained('users')->restrictOnDelete();
            $table->decimal('readiness_score', 6, 2)->default(0);
            $table->decimal('dss_wsm_score', 6, 2)->nullable();
            $table->string('outcome', 40); // continue_expand, fix_action_plan, redesign
            $table->json('threshold_snapshot')->nullable();
            $table->json('dss_criteria_snapshot')->nullable();
            $table->text('rationale');
            $table->date('date');
            $table->timestamps();
        });

        Schema::create('action_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('decision_id')->constrained('decisions')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('stakeholders')->restrictOnDelete();
            $table->text('description');
            $table->date('due_at');
            $table->string('status', 30)->default('pending'); // pending, in_progress, completed, overdue
            $table->string('target')->nullable();
            $table->string('evidence_path')->nullable();
            $table->timestamps();
        });

        Schema::create('dss_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->nullable()->constrained('partnerships')->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('evaluated_by')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->decimal('urgency_score', 5, 2)->default(0);
            $table->decimal('impact_score', 5, 2)->default(0);
            $table->decimal('feasibility_score', 5, 2)->default(0);
            $table->decimal('inclusivity_score', 5, 2)->default(0);
            $table->decimal('sustainability_score', 5, 2)->default(0);
            $table->decimal('resource_availability_score', 5, 2)->default(0);
            $table->json('weights_snapshot');
            $table->decimal('wsm_score', 6, 2)->default(0);
            $table->string('priority_label', 40)->default('Sedang');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dss_evaluations');
        Schema::dropIfExists('action_items');
        Schema::dropIfExists('decisions');
        Schema::dropIfExists('assessment_scores');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('indicators');
    }
};
