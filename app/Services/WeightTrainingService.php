<?php

namespace App\Services;

use App\Enums\MeasurementUnit;
use App\Models\WeightTrainingSet;
use InvalidArgumentException;

class WeightTrainingService
{
    public function calculateVolume(float $weight, int $reps): float
    {
        if ($weight < 0 || $reps < 1) {
            throw new InvalidArgumentException('Weight must be non-negative and reps must be at least 1.');
        }

        return round($weight * $reps, 2);
    }

    /**
     * Estimate 1-Rep Max using the Epley formula: weight * (1 + reps / 30).
     */
    public function calculateEstimatedOneRepMax(float $weight, int $reps): ?float
    {
        if ($weight < 0 || $reps < 1) {
            throw new InvalidArgumentException('Weight must be non-negative and reps must be at least 1.');
        }

        if ($weight <= 0.0) {
            return null;
        }

        if ($reps === 1) {
            return round($weight, 2);
        }

        return round($weight * (1 + ($reps / 30)), 2);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForCreate(array $data): array
    {
        $data['exercise_name'] = trim((string) $data['exercise_name']);
        $data['set_number'] = isset($data['set_number']) ? (int) $data['set_number'] : 1;
        $data['reps'] = (int) $data['reps'];
        $data['weight'] = isset($data['weight']) ? (float) $data['weight'] : 0.0;
        $data['weight_unit'] = isset($data['weight_unit'])
            ? ($data['weight_unit'] instanceof MeasurementUnit ? $data['weight_unit'] : MeasurementUnit::from((string) $data['weight_unit']))
            : MeasurementUnit::Kg;
        $data['performed_at'] = $data['performed_at'] ?? now();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForUpdate(array $data): array
    {
        if (array_key_exists('exercise_name', $data)) {
            $data['exercise_name'] = trim((string) $data['exercise_name']);
        }

        if (array_key_exists('weight_unit', $data) && ! $data['weight_unit'] instanceof MeasurementUnit) {
            $data['weight_unit'] = MeasurementUnit::from((string) $data['weight_unit']);
        }

        return $data;
    }

    /**
     * @return array{volume: float, estimated_one_rep_max: ?float}
     */
    public function metricsForSet(WeightTrainingSet $set): array
    {
        $weight = (float) $set->weight;
        $reps = (int) $set->reps;

        return [
            'volume' => $this->calculateVolume($weight, $reps),
            'estimated_one_rep_max' => $this->calculateEstimatedOneRepMax($weight, $reps),
        ];
    }
}
