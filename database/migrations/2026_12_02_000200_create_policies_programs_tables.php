<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('stakeholders')->restrictOnDelete();
            $table->string('title');
            $table->string('reference', 120);
            $table->string('category', 60)->default('regulation'); // regulation, guideline, zoning, chse_standard, budget_policy
            $table->text('summary')->nullable();
            $table->date('effective_at');
            $table->string('document_path')->nullable();
            $table->string('status', 30)->default('active'); // draft, active, archived
            $table->string('implementation_status', 30)->default('in_progress'); // planned, in_progress, implemented, needs_review
            $table->text('gap_analysis')->nullable();
            $table->unsignedTinyInteger('governance_score')->default(75);
            $table->unsignedTinyInteger('accountability_score')->default(75);
            $table->unsignedTinyInteger('adaptive_score')->default(70);
            $table->unsignedTinyInteger('resilience_score')->default(72);
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained('partnerships')->cascadeOnDelete();
            $table->foreignId('policy_id')->nullable()->constrained('policies')->nullOnDelete();
            $table->foreignId('lead_id')->constrained('stakeholders')->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('target');
            $table->date('starts_at')->nullable();
            $table->date('due_at');
            $table->string('status', 30)->default('planned'); // planned, active, completed, on_hold, cancelled
            $table->decimal('budget_limit', 15, 2)->default(0);
            $table->text('output_summary')->nullable();
            $table->text('outcome_summary')->nullable();
            $table->timestamps();
        });

        Schema::create('allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('stakeholder_id')->constrained('stakeholders')->restrictOnDelete();
            $table->string('resource_type', 50)->default('budget'); // budget, in_kind, human_resource, facility
            $table->string('contribution_description')->nullable();
            $table->decimal('requested_amount', 15, 2)->default(0);
            $table->decimal('allocated_amount', 15, 2)->default(0);
            $table->decimal('realized_amount', 15, 2)->default(0);
            $table->decimal('benefit_amount', 15, 2)->default(0);
            $table->text('benefit_notes')->nullable();
            $table->timestamps();

            $table->unique(['program_id', 'stakeholder_id']);
        });

        Schema::create('progress_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allocation_id')->constrained('allocations')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->date('reported_at');
            $table->unsignedTinyInteger('progress_pct')->default(0);
            $table->text('notes')->nullable();
            $table->string('evidence_path')->nullable();
            $table->string('validation_status', 30)->default('pending'); // pending, validated, rejected
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('risks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('stakeholders')->restrictOnDelete();
            $table->string('category', 50)->default('operational'); // social, environmental, operational, financial, governance
            $table->text('description');
            $table->unsignedTinyInteger('likelihood')->default(3); // 1-5
            $table->unsignedTinyInteger('impact')->default(3); // 1-5
            $table->text('mitigation')->nullable();
            $table->unsignedTinyInteger('residual_likelihood')->nullable();
            $table->unsignedTinyInteger('residual_impact')->nullable();
            $table->string('status', 30)->default('open'); // open, mitigating, monitored, closed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risks');
        Schema::dropIfExists('progress_updates');
        Schema::dropIfExists('allocations');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('policies');
    }
};
