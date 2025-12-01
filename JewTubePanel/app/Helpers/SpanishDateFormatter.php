<?php

namespace App\Helpers;

use DateTime;
use DateTimeZone;

class SpanishDateFormatter
{
    /**
     * Format date to Spanish format: "7 de agosto de 2025, 10:00:11 p.m. UTC-6"
     */
    public static function format($date = null): string
    {
        // Create DateTime object
        if ($date instanceof DateTime) {
            $dateTime = $date;
        } elseif (is_string($date)) {
            $dateTime = new DateTime($date);
        } else {
            $dateTime = new DateTime();
        }
        
        // Set timezone to Mexico City (UTC-6)
        $dateTime->setTimezone(new DateTimeZone('America/Mexico_City'));
        
        // Spanish month names
        $months = [
            1 => 'enero',
            2 => 'febrero',
            3 => 'marzo',
            4 => 'abril',
            5 => 'mayo',
            6 => 'junio',
            7 => 'julio',
            8 => 'agosto',
            9 => 'septiembre',
            10 => 'octubre',
            11 => 'noviembre',
            12 => 'diciembre'
        ];
        
        // Get date parts
        $day = $dateTime->format('j');
        $month = $months[(int)$dateTime->format('n')];
        $year = $dateTime->format('Y');
        $hour = (int)$dateTime->format('g');
        $minute = $dateTime->format('i');
        $second = $dateTime->format('s');
        $ampm = strtolower($dateTime->format('A')) === 'am' ? 'a.m.' : 'p.m.';
        
        // Format: "7 de agosto de 2025, 10:00:11 p.m. UTC-6"
        return sprintf(
            '%d de %s de %s, %d:%s:%s %s UTC-6',
            $day,
            $month,
            $year,
            $hour,
            $minute,
            $second,
            $ampm
        );
    }
    
    /**
     * Clean any double-encoded quotes from a date string
     */
    public static function clean(string $dateString): string
    {
        // Remove any double quotes that might have been added by JSON encoding
        $cleaned = trim($dateString, '"');
        
        // Remove any escaped quotes
        $cleaned = str_replace('\"', '"', $cleaned);
        
        // Remove any extra quotes patterns like ""text""
        $cleaned = preg_replace('/^"+(.*?)"+$/', '$1', $cleaned);
        
        return $cleaned;
    }
}