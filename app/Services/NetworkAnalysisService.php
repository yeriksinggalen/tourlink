<?php

namespace App\Services;

use App\Models\Partnership;
use App\Models\Stakeholder;
use App\Models\SystemSetting;

class NetworkAnalysisService
{
    /**
     * Karakteristik Graf Jejaring TourLink:
     * - Jenis Graf: Undirected (tidak berarah) & Weighted (berbobot 1..5 per kemitraan, terakumulasi jika lebih dari 1 kemitraan).
     * - Node: Stakeholder terverifikasi/terdaftar pada Destinasi Pesisir Arunika.
     * - Edge: Relasi kemitraan yang diturunkan dari tabel `partnership_parties` untuk setiap pasangan stakeholder
     *   yang terhubung dalam kemitraan yang sama (status: active / pending_approvals / submitted).
     */
    public function analyze(?string $statusFilter = 'active'): array
    {
        $stakeholders = Stakeholder::orderBy('id')->get();
        $n = $stakeholders->count();

        $partnershipQuery = Partnership::with('parties.stakeholder');
        if ($statusFilter && $statusFilter !== 'all') {
            $partnershipQuery->where('status', $statusFilter);
        } else {
            $partnershipQuery->whereNotIn('status', [Partnership::STATUS_REJECTED, Partnership::STATUS_CLOSED]);
        }
        $partnerships = $partnershipQuery->get();

        // Build adjacency matrix & edge metadata
        $adj = [];
        $edgeMap = [];
        foreach ($stakeholders as $s) {
            $adj[$s->id] = [];
        }

        foreach ($partnerships as $partnership) {
            $parties = $partnership->parties;
            $count = $parties->count();
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $parties[$i];
                    $b = $parties[$j];
                    $u = min($a->stakeholder_id, $b->stakeholder_id);
                    $v = max($a->stakeholder_id, $b->stakeholder_id);
                    if ($u === $v) {
                        continue;
                    }

                    $strength = (int) round(($a->relationship_strength + $b->relationship_strength) / 2);
                    $key = "{$u}-{$v}";

                    if (! isset($edgeMap[$key])) {
                        $edgeMap[$key] = [
                            'source' => $u,
                            'target' => $v,
                            'weight' => 0,
                            'partnership_count' => 0,
                            'relationship_types' => [],
                            'partnerships' => [],
                        ];
                    }

                    $edgeMap[$key]['weight'] += max(1, $strength);
                    $edgeMap[$key]['partnership_count'] += 1;
                    $edgeMap[$key]['relationship_types'][] = $a->relationship_type;
                    $edgeMap[$key]['relationship_types'][] = $b->relationship_type;
                    $edgeMap[$key]['partnerships'][] = $partnership->title;

                    $adj[$u][$v] = $edgeMap[$key]['weight'];
                    $adj[$v][$u] = $edgeMap[$key]['weight'];
                }
            }
        }

        $nodeIds = $stakeholders->pluck('id')->all();
        $edgeCount = count($edgeMap);
        $density = $n > 1 ? round((2 * $edgeCount) / ($n * ($n - 1)), 4) : 0.0;

        // Brandes algorithm for unweighted shortest-path betweenness centrality
        $betweenness = array_fill_keys($nodeIds, 0.0);
        foreach ($nodeIds as $s) {
            $stack = [];
            $pred = array_fill_keys($nodeIds, []);
            $sigma = array_fill_keys($nodeIds, 0.0);
            $dist = array_fill_keys($nodeIds, -1);

            $sigma[$s] = 1.0;
            $dist[$s] = 0;
            $queue = [$s];

            while (! empty($queue)) {
                $v = array_shift($queue);
                $stack[] = $v;

                foreach (array_keys($adj[$v] ?? []) as $w) {
                    if ($dist[$w] < 0) {
                        $queue[] = $w;
                        $dist[$w] = $dist[$v] + 1;
                    }
                    if ($dist[$w] === $dist[$v] + 1) {
                        $sigma[$w] += $sigma[$v];
                        $pred[$w][] = $v;
                    }
                }
            }

            $delta = array_fill_keys($nodeIds, 0.0);
            while (! empty($stack)) {
                $w = array_pop($stack);
                foreach ($pred[$w] as $v) {
                    if ($sigma[$w] > 0) {
                        $delta[$v] += ($sigma[$v] / $sigma[$w]) * (1.0 + $delta[$w]);
                    }
                }
                if ($w !== $s) {
                    $betweenness[$w] += $delta[$w];
                }
            }
        }

        $normFactor = ($n > 2) ? (($n - 1) * ($n - 2)) : 1;

        $metrics = [];
        $cyNodes = [];
        foreach ($stakeholders as $s) {
            $deg = count($adj[$s->id] ?? []);
            $weightedDeg = array_sum($adj[$s->id] ?? []);
            $degCentrality = $n > 1 ? round($deg / ($n - 1), 4) : 0.0;
            // Undirected graph divides Brandes sum by 2, then normalizes by (n-1)(n-2)/2 -> equivalent to dividing by (n-1)(n-2)
            $betCentrality = $n > 2 ? round($betweenness[$s->id] / $normFactor, 4) : 0.0;
            $strategicScore = round(($degCentrality * 50) + ($betCentrality * 30) + (($s->power_score / 100) * 20), 2);

            $metrics[$s->id] = [
                'stakeholder' => $s,
                'degree' => $deg,
                'weighted_degree' => $weightedDeg,
                'degree_centrality' => $degCentrality,
                'betweenness_centrality' => $betCentrality,
                'strategic_score' => $strategicScore,
                'is_strategic' => $degCentrality >= 0.4 || $betCentrality >= 0.1 || $s->power_score >= 85,
            ];

            $cyNodes[] = [
                'data' => [
                    'id' => 's' . $s->id,
                    'stakeholder_id' => $s->id,
                    'label' => $s->name,
                    'type' => $s->type,
                    'type_label' => $s->type_label,
                    'classification' => $s->classification,
                    'status' => $s->status,
                    'degree' => $deg,
                    'weighted_degree' => $weightedDeg,
                    'degree_centrality' => $degCentrality,
                    'betweenness_centrality' => $betCentrality,
                    'power_score' => $s->power_score,
                    'interest_score' => $s->interest_score,
                    'strategic_score' => $strategicScore,
                ],
            ];
        }

        usort($metrics, fn ($a, $b) => $b['strategic_score'] <=> $a['strategic_score']);

        $cyEdges = [];
        foreach ($edgeMap as $key => $edge) {
            $types = array_values(array_unique($edge['relationship_types']));
            $cyEdges[] = [
                'data' => [
                    'id' => 'e' . $key,
                    'source' => 's' . $edge['source'],
                    'target' => 's' . $edge['target'],
                    'weight' => $edge['weight'],
                    'partnership_count' => $edge['partnership_count'],
                    'relationship_type' => implode(', ', $types),
                    'label' => $edge['partnership_count'] . ' kemitraan (bobot ' . $edge['weight'] . ')',
                    'partnerships' => array_values(array_unique($edge['partnerships'])),
                ],
            ];
        }

        return [
            'graph_mode' => SystemSetting::getValue('network_graph_mode', 'undirected_weighted'),
            'node_count' => $n,
            'edge_count' => $edgeCount,
            'network_density' => $density,
            'avg_degree' => $n > 0 ? round((2 * $edgeCount) / $n, 2) : 0.0,
            'metrics' => $metrics,
            'elements' => [
                'nodes' => $cyNodes,
                'edges' => $cyEdges,
            ],
        ];
    }
}
