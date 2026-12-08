<?php

namespace App\Services;

class GradingEngine
{
    public function evaluate(string $scheme, float $percentage): array
    {
        return match ($scheme) {
            'cbse_9' => match (true) {
                $percentage >= 91 => ['A1', 10.0, 'Pass'],
                $percentage >= 81 => ['A2', 9.0, 'Pass'],
                $percentage >= 71 => ['B1', 8.0, 'Pass'],
                $percentage >= 61 => ['B2', 7.0, 'Pass'],
                $percentage >= 51 => ['C1', 6.0, 'Pass'],
                $percentage >= 41 => ['C2', 5.0, 'Pass'],
                $percentage >= 33 => ['D', 4.0, 'Pass'],
                default => ['E', 0.0, 'Fail'],
            },
            'percentage' => match (true) {
                $percentage >= 75 => ['Distinction', 10.0, 'Pass'],
                $percentage >= 60 => ['First', 8.0, 'Pass'],
                $percentage >= 45 => ['Second', 6.0, 'Pass'],
                $percentage >= 33 => ['Third', 5.0, 'Pass'],
                default => ['Fail', 0.0, 'Fail'],
            },
            default => match (true) {
                $percentage >= 90 => ['O', 10.0, 'Pass'],
                $percentage >= 80 => ['A+', 9.0, 'Pass'],
                $percentage >= 70 => ['A', 8.0, 'Pass'],
                $percentage >= 60 => ['B+', 7.0, 'Pass'],
                $percentage >= 50 => ['B', 6.0, 'Pass'],
                $percentage >= 40 => ['C', 5.0, 'Pass'],
                default => ['F', 0.0, 'Backlog'],
            },
        };
    }

    public function divisionLabel(float $percentage): string
    {
        return match (true) {
            $percentage >= 75 => 'Distinction',
            $percentage >= 60 => 'First Division',
            $percentage >= 45 => 'Second Division',
            $percentage >= 33 => 'Third Division',
            default => 'Needs Improvement',
        };
    }
}
