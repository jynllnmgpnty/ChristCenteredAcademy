<?php

namespace App\Services;

class GradingEngine
{
    /**
     * Convert numeric averages to standard letter grades.
     */
    public static function convertToLetter(float $average): string
    {
        if ($average >= 98) return 'A+';
        if ($average >= 95) return 'A';
        if ($average >= 90) return 'A-';
        if ($average >= 87) return 'B+';
        if ($average >= 84) return 'B';
        if ($average >= 81) return 'B-';
        if ($average >= 79) return 'C+';
        if ($average >= 77) return 'C';
        if ($average >= 75) return 'C-';
        return 'D';
    }

    /**
     * Translate Kindergarten progress checklist values.
     */
    public static function getKinderCompetency(string $score): string
    {
        $map = [
            'C' => 'Consistent',
            'D' => 'Developing',
            'B' => 'Beginning'
        ];
        return $map[strtoupper($score)] ?? 'Beginning';
    }

    /**
     * Map student observed character evaluation codes to text.
     */
    public static function getObservedValue(string $val): string
    {
        $map = [
            'AO' => 'Always Observed',
            'SO' => 'Sometimes Observed',
            'RO' => 'Rarely Observed',
            'NO' => 'Not Observed'
        ];
        return $map[strtoupper($val)] ?? 'Not Observed';
    }

    /**
     * Auto-calculate composite MAPEH Grade from component weights.
     * Derived from equal 25% weights for Music, Arts, PE, and Health.
     */
    public static function calculateMapeh(float $music, float $arts, float $pe, float $health): float
    {
        return ($music + $arts + $pe + $health) / 4;
    }
}
