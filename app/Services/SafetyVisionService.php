<?php

namespace App\Services;

use App\Services\Ai\AiException;
use App\Services\Ai\AiTasks;
use App\Services\Ai\Fallbacks;

/**
 * BYOK vision analysis (Gemini / OpenAI) with an offline demo fallback.
 * Returns the spec JSON contract used by the AI Photo Safety Inspection Engine.
 */
class SafetyVisionService
{
    /**
     * @return array{overallScore:int,riskLevel:string,hazards:array,positiveObservations:array,summary:string,source:string,model:?string}
     */
    public function analyze(string $jpegBytes, string $zoneName, string $inspectionType, bool $demo = false): array
    {
        if ($demo) {
            $a = Fallbacks::photo($zoneName, $inspectionType, random_int(0, 2));
            return $this->contract($a, true, null);
        }

        [$a, $offline, $model] = AiTasks::run(
            'photo',
            ['zone' => $zoneName, 'type' => $inspectionType],
            ['mime' => 'image/jpeg', 'base64' => base64_encode($jpegBytes)],
            fn () => Fallbacks::photo($zoneName, $inspectionType, random_int(0, 2))
        );

        return $this->contract($a, $offline, $model);
    }

    /** Normalize internal snake_case shape to the spec JSON contract. */
    public function contract(array $a, bool $offline, ?string $model): array
    {
        $hazards = [];
        foreach (($a['hazards'] ?? []) as $h) {
            $hazards[] = [
                'title' => (string) ($h['title'] ?? 'Unspecified hazard'),
                'category' => (string) ($h['category'] ?? 'Other'),
                'severity' => (string) ($h['severity'] ?? 'medium'),
                'visualDescription' => (string) ($h['description'] ?? ''),
                'standard' => (string) ($h['standard'] ?? 'ISO 45001 §8.1.2'),
                'immediateFix' => array_values((array) ($h['actions'] ?? [])),
                'missingPpe' => array_values((array) ($h['ppe'] ?? [])),
                // snake_case aliases for internal consumers
                'description' => (string) ($h['description'] ?? ''),
                'actions' => array_values((array) ($h['actions'] ?? [])),
                'ppe' => array_values((array) ($h['ppe'] ?? [])),
            ];
        }

        return [
            'overallScore' => (int) ($a['overall_score'] ?? 0),
            'riskLevel' => (string) ($a['risk_level'] ?? 'low'),
            'hazards' => $hazards,
            'positiveObservations' => array_values((array) ($a['positives'] ?? [])),
            'summary' => (string) ($a['summary'] ?? ''),
            'source' => $offline ? 'demo' : 'ai',
            'model' => $model,
            // snake_case aliases
            'overall_score' => (int) ($a['overall_score'] ?? 0),
            'risk_level' => (string) ($a['risk_level'] ?? 'low'),
            'positives' => array_values((array) ($a['positives'] ?? [])),
        ];
    }
}
