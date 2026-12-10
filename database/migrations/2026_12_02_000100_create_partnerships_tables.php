<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partnerships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposer_id')->constrained('stakeholders')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_partnership_id')->nullable()->constrained('partnerships')->nullOnDelete();
            $table->string('title');
            $table->text('objective');
            $table->string('partnership_type', 60)->default('co_management');
            $table->text('rights_obligations')->nullable();
            $table->text('expected_benefits')->nullable();
            $table->text('initial_risks')->nullable();
            $table->string('status', 40)->default('draft'); // draft, submitted, under_review, revision_requested, pending_approvals, active, rejected, closed, expired
            $table->text('review_notes')->nullable();
            $table->string('agreement_path')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->unsignedInteger('revision_count')->default(0);
            $table->timestamps();
        });

        Schema::create('partnership_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained('partnerships')->cascadeOnDelete();
            $table->foreignId('stakeholder_id')->constrained('stakeholders')->restrictOnDelete();
            $table->string('role_in_partnership', 50)->default('partner'); // proposer, partner, approver, coordinator
            $table->string('relationship_type', 60)->default('co_marketing'); // co_marketing, supply_chain, conservation, infrastructure, capacity_building, governance
            $table->unsignedTinyInteger('relationship_strength')->default(3); // 1-5
            $table->boolean('requires_approval')->default(true);
            $table->string('approval_status', 30)->default('pending'); // pending, approved, rejected, revision_requested
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['partnership_id', 'stakeholder_id']);
        });

        Schema::create('partnership_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partnership_id')->constrained('partnerships')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partnership_histories');
        Schema::dropIfExists('partnership_parties');
        Schema::dropIfExists('partnerships');
    }
};
