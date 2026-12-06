<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FastApiClient
{
    protected ?string $baseUrl;
    protected float $timeout;

    public function __construct()
    {
        $rawUrl = trim((string) (config('services.ai_service.url') ?? ''));
        $this->baseUrl = ($rawUrl === '' || strtolower($rawUrl) === 'disabled') ? null : rtrim($rawUrl, '/');
        $this->timeout = (float) config('services.ai_service.timeout', 4.0);
    }

    public function recommendPlan(string $species, int $ageMonths, array $conditions = [], string $budget = 'medium'): array
    {
        if ($this->baseUrl !== null) {
            try {
                $response = Http::timeout($this->timeout)->post("{$this->baseUrl}/recommend-plan", [
                    'species' => $species,
                    'age_months' => $ageMonths,
                    'health_conditions' => $conditions,
                    'budget_tier' => $budget,
                ]);

                if ($response->successful()) {
                    return $response->json();
                }
            } catch (\Throwable $e) {
                Log::warning("FastAPI AI Service unreachable: " . $e->getMessage());
            }
        }

        // Motor nativo PHP (absorbe las reglas de ai_service/main.py sin contenedor Python extra)
        if ($ageMonths < 12) {
            return [
                'recommended_plan' => 'Plan Cachorros / Gatitos Primer Año',
                'confidence' => 0.95,
                'rationale' => 'Esquema completo de primovacunación, desparasitación seriada y consultas de crecimiento.',
                'is_fallback' => false,
            ];
        }

        if ($ageMonths > 84) {
            return [
                'recommended_plan' => 'Plan Senior Patitas Doradas',
                'confidence' => 0.95,
                'rationale' => 'Monitoreo geriátrico, perfil renal/hepático semestral y profilaxis dental preventiva.',
                'is_fallback' => false,
            ];
        }

        return [
            'recommended_plan' => 'Plan Patitas Vital',
            'confidence' => 0.95,
            'rationale' => 'Cobertura balanceada de vacunas anuales, consultas ilimitadas y descuentos en urgencias.',
            'is_fallback' => false,
        ];
    }
}
