<?php

namespace App\Services;

use App\Models\Allocation;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Decision;
use App\Models\Policy;
use App\Models\Program;
use App\Models\Risk;
use App\Models\SystemSetting;

class AnalyticsService
{
    public function getDashboardSummary(): array
    {
        $allocations = Allocation::with('stakeholder', 'program')->get();
        $totalRequested = (float) $allocations->sum('requested_amount');
        $totalAllocated = (float) $allocations->sum('allocated_amount');
        $totalRealized = (float) $allocations->sum('realized_amount');
        $totalBenefit = (float) $allocations->sum('benefit_amount');

        $assessments = Assessment::with('scores.indicator')->get();

        $kpiIndex = $this->averageGroupScore($assessments, 'KPI');
        $tblScores = $this->tblBreakdown($assessments);
        $chseScores = $this->chseBreakdown($assessments);
        $govAvg = round((float) Policy::all()->avg(fn (Policy $p) => $p->average_governance_score), 2);

        $risks = Risk::all();
        $highThreshold = (int) SystemSetting::getValue('risk_threshold_high', 15);
        $mediumThreshold = (int) SystemSetting::getValue('risk_threshold_medium', 8);

        $riskCounts = [
            'high' => $risks->filter(fn (Risk $r) => $r->risk_score >= $highThreshold)->count(),
            'medium' => $risks->filter(fn (Risk $r) => $r->risk_score >= $mediumThreshold && $r->risk_score < $highThreshold)->count(),
            'low' => $risks->filter(fn (Risk $r) => $r->risk_score < $mediumThreshold)->count(),
        ];

        return [
            'total_requested' => $totalRequested,
            'total_allocated' => $totalAllocated,
            'total_realized' => $totalRealized,
            'total_benefit' => $totalBenefit,
            'realization_pct' => $totalAllocated > 0 ? round(($totalRealized / $totalAllocated) * 100, 1) : 0.0,
            'kpi_index' => $kpiIndex,
            'tbl' => $tblScores,
            'sustainability_index' => $tblScores['index'],
            'chse' => $chseScores,
            'shared_value_index' => $chseScores['index'],
            'governance_index' => $govAvg,
            'risk_counts' => $riskCounts,
            'benefit_distribution' => $this->benefitDistributionByStakeholder($allocations),
        ];
    }

    public function averageGroupScore($assessments, string $moduleGroup): float
    {
        $scores = $assessments->flatMap->scores->filter(
            fn (AssessmentScore $s) => $s->indicator?->module_group === $moduleGroup
        );

        if ($scores->isEmpty()) {
            return 0.0;
        }

        return round((float) $scores->avg('normalized_score'), 2);
    }

    public function tblBreakdown($assessments): array
    {
        $scores = $assessments->flatMap->scores->filter(
            fn (AssessmentScore $s) => $s->indicator?->module_group === 'TBL'
        );

        $people = round((float) ($scores->filter(fn ($s) => $s->indicator?->dimension === 'People')->avg('normalized_score') ?? 0), 2);
        $planet = round((float) ($scores->filter(fn ($s) => $s->indicator?->dimension === 'Planet')->avg('normalized_score') ?? 0), 2);
        $profit = round((float) ($scores->filter(fn ($s) => $s->indicator?->dimension === 'Profit')->avg('normalized_score') ?? 0), 2);

        $nonZero = array_filter([$people, $planet, $profit], fn ($v) => $v > 0);
        $index = count($nonZero) > 0 ? round(array_sum($nonZero) / count($nonZero), 2) : 0.0;

        return [
            'people' => $people,
            'planet' => $planet,
            'profit' => $profit,
            'index' => $index,
        ];
    }

    public function chseBreakdown($assessments): array
    {
        $scores = $assessments->flatMap->scores->filter(
            fn (AssessmentScore $s) => $s->indicator?->module_group === 'CHSE'
        );

        $dims = ['Cleanliness', 'Health', 'Safety', 'Environment', 'LocalSupply'];
        $result = [];
        foreach ($dims as $dim) {
            $result[strtolower($dim)] = round((float) ($scores->filter(fn ($s) => $s->indicator?->dimension === $dim)->avg('normalized_score') ?? 0), 2);
        }

        $vals = array_filter($result, fn ($v) => $v > 0);
        $result['index'] = count($vals) > 0 ? round(array_sum($vals) / count($vals), 2) : 0.0;

        return $result;
    }

    public function benefitDistributionByStakeholder($allocations): array
    {
        $grouped = $allocations->groupBy('stakeholder_id')->map(function ($rows) {
            $stakeholder = $rows->first()->stakeholder;
            $allocated = (float) $rows->sum('allocated_amount');
            $benefit = (float) $rows->sum('benefit_amount');
            $ratio = $allocated > 0 ? round($benefit / $allocated, 2) : 0.0;

            return [
                'stakeholder_id' => $stakeholder?->id,
                'stakeholder_name' => $stakeholder?->name ?? 'Unknown',
                'type_label' => $stakeholder?->type_label ?? '-',
                'allocated' => $allocated,
                'realized' => (float) $rows->sum('realized_amount'),
                'benefit' => $benefit,
                'ratio' => $ratio,
            ];
        })->values();

        $benefits = $grouped->pluck('benefit')->filter(fn ($v) => $v > 0)->values()->all();
        $gini = $this->calculateGini($benefits);
        $avgBenefit = count($benefits) > 0 ? array_sum($benefits) / count($benefits) : 0;

        return [
            'rows' => $grouped->sortByDesc('benefit')->values()->all(),
            'gini_index' => $gini,
            'avg_benefit' => round($avgBenefit, 0),
            'equity_status' => $gini <= 0.25 ? 'Merata' : ($gini <= 0.40 ? 'Cukup Merata' : 'Perlu Pemerataan'),
        ];
    }

    public function calculateGini(array $values): float
    {
        $n = count($values);
        if ($n <= 1) {
            return 0.0;
        }
        sort($values);
        $sum = array_sum($values);
        if ($sum <= 0) {
            return 0.0;
        }

        $numerator = 0.0;
        foreach ($values as $i => $val) {
            $numerator += (2 * ($i + 1) - $n - 1) * $val;
        }

        return round($numerator / ($n * $sum), 3);
    }

    public function computeWsmScore(array $criteriaScores, ?array $weights = null): array
    {
        $weights = $weights ?? SystemSetting::getJson('dss_weights', [
            'urgency' => 0.20,
            'impact' => 0.25,
            'feasibility' => 0.15,
            'inclusivity' => 0.15,
            'sustainability' => 0.15,
            'resource_availability' => 0.10,
        ]);

        $totalWeight = array_sum($weights) ?: 1;
        $weighted = 0.0;
        foreach ($weights as $key => $w) {
            $score = (float) ($criteriaScores[$key] ?? 0);
            $weighted += $score * ($w / $totalWeight);
        }
        $wsm = round($weighted, 2);

        $priority = $wsm >= 80 ? 'Prioritas Tinggi' : ($wsm >= 65 ? 'Prioritas Sedang' : 'Prioritas Rendah');

        return [
            'wsm_score' => $wsm,
            'priority_label' => $priority,
            'weights' => $weights,
        ];
    }

    public function computeProgramReadiness(Program $program): array
    {
        $program->loadMissing(['assessments.scores', 'risks', 'allocations.latestProgress']);
        $assessmentAvg = $program->assessments->isNotEmpty()
            ? $program->assessments->avg(fn ($a) => $a->weighted_index)
            : 0.0;

        $progressAvg = $program->average_progress;
        $highRisks = $program->risks->filter(fn ($r) => $r->risk_score >= (int) SystemSetting::getValue('risk_threshold_high', 15))->count();
        $riskPenalty = min(15, $highRisks * 4);

        $readiness = $assessmentAvg > 0
            ? round(max(0, min(100, ($assessmentAvg * 0.7) + ($progressAvg * 0.3) - $riskPenalty)), 2)
            : round(max(0, min(100, $progressAvg - $riskPenalty)), 2);

        $continueThreshold = (float) SystemSetting::getValue('readiness_threshold_continue', 75);
        $fixThreshold = (float) SystemSetting::getValue('readiness_threshold_fix', 55);

        $outcome = match (true) {
            $readiness >= $continueThreshold => Decision::OUTCOME_CONTINUE,
            $readiness >= $fixThreshold => Decision::OUTCOME_FIX,
            default => Decision::OUTCOME_REDESIGN,
        };

        return [
            'readiness_score' => $readiness,
            'recommended_outcome' => $outcome,
            'thresholds' => [
                'continue' => $continueThreshold,
                'fix' => $fixThreshold,
            ],
            'assessment_avg' => round($assessmentAvg, 2),
            'progress_avg' => $progressAvg,
            'high_risk_count' => $highRisks,
        ];
    }
}
