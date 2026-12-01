<?php

namespace App\Http\Traits;

use Illuminate\Http\Request;

/**
 * Trait SanitizesFormInput
 *
 * Implements Postel's Law (Robustness Principle): "Be conservative in what you send, be liberal in what you accept."
 * Flexible acceptance and automatic sanitization of user-submitted currency, amounts, and phone numbers.
 */
trait SanitizesFormInput
{
    /**
     * Sanitize request inputs for numeric currencies, amounts, and phone numbers.
     *
     * @param Request $request
     * @param array $amountFields List of input keys expected to be monetary numbers
     * @param array $phoneFields List of input keys expected to be phone numbers
     * @return void
     */
    protected function sanitizeCommonInputs(Request $request, array $amountFields = [], array $phoneFields = []): void
    {
        $mergeData = [];

        foreach ($amountFields as $field) {
            if ($request->has($field)) {
                $raw = $request->input($field);
                if (is_string($raw) && trim($raw) !== '') {
                    // Strip currency symbols (₱, $), commas, and spaces
                    $cleaned = preg_replace('/[^\d.]/', '', $raw);
                    // Handle cases with multiple decimal points
                    if (substr_count($cleaned, '.') > 1) {
                        $parts = explode('.', $cleaned);
                        $cleaned = array_shift($parts) . '.' . implode('', $parts);
                    }
                    $mergeData[$field] = $cleaned === '' ? null : (is_numeric($cleaned) ? (float) $cleaned : $cleaned);
                }
            }
        }

        foreach ($phoneFields as $field) {
            if ($request->has($field)) {
                $raw = $request->input($field);
                if (is_string($raw) && trim($raw) !== '') {
                    // Normalize phone number (strip whitespace, dashes, parentheses)
                    $cleaned = preg_replace('/[^\d+]/', '', $raw);
                    if (str_starts_with($cleaned, '+63')) {
                        $cleaned = '0' . substr($cleaned, 3);
                    } elseif (str_starts_with($cleaned, '63') && strlen($cleaned) === 12) {
                        $cleaned = '0' . substr($cleaned, 2);
                    }
                    $mergeData[$field] = $cleaned;
                }
            }
        }

        if (!empty($mergeData)) {
            $request->merge($mergeData);
        }
    }
}

