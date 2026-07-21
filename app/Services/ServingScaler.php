<?php

namespace App\Services;

use App\Models\Dish;

/**
 * Deterministic ingredient scaling — no AI, no quota, no hallucinated math.
 *
 * Parses a leading quantity from each ingredient/spice line ("2 tbsp...",
 * "1/2 cup...", "1 1/2 kg...", "½ tsp...") and multiplies it. Returns null
 * when the recipe can't be scaled reliably (no servings count, or fewer than
 * half the lines parseable) — the caller then falls back to the AI.
 */
class ServingScaler
{
    private const UNICODE_FRACTIONS = [
        '½' => 0.5, '¼' => 0.25, '¾' => 0.75, '⅓' => 1 / 3, '⅔' => 2 / 3,
    ];

    /** @return list<string>|null */
    public function scale(Dish $dish, int $target): ?array
    {
        $original = (int) $dish->servings;
        if ($original < 1 || $target < 1) {
            return null;
        }

        $lines = $this->lines($dish);
        if ($lines === []) {
            return null;
        }

        $factor = $target / $original;
        $scaled = [];
        $parsedCount = 0;

        foreach ($lines as $line) {
            [$text, $parsed] = $this->scaleLine($line, $factor);
            $scaled[] = $parsed ? $text : $text.' — adjust to taste';
            $parsedCount += (int) $parsed;
        }

        // Under half parseable → this recipe stores quantities as prose;
        // deterministic output would be more wrong than helpful.
        if ($parsedCount < count($lines) / 2) {
            return null;
        }

        return $scaled;
    }

    /** @return list<string> */
    private function lines(Dish $dish): array
    {
        $raw = trim(($dish->ingredients ?? '')."\n".($dish->spices ?? ''));
        if ($raw === '') {
            return [];
        }

        return collect(preg_split('/\r\n|\r|\n/', $raw))
            ->map(fn ($l) => trim($l))
            ->filter()
            ->values()
            ->all();
    }

    /** @return array{0: string, 1: bool} [scaled line, was parseable] */
    private function scaleLine(string $line, float $factor): array
    {
        $pattern = '/^\s*(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:[.,]\d+)?|['.implode('', array_keys(self::UNICODE_FRACTIONS)).'])\s*/u';

        if (! preg_match($pattern, $line, $m)) {
            return [$line, false];
        }

        $value = $this->toFloat(trim($m[1]));
        if ($value === null) {
            return [$line, false];
        }

        $scaled = $value * $factor;
        $rest = mb_substr($line, mb_strlen($m[0]));

        return [$this->format($scaled).' '.$rest, true];
    }

    private function toFloat(string $qty): ?float
    {
        if (isset(self::UNICODE_FRACTIONS[$qty])) {
            return self::UNICODE_FRACTIONS[$qty];
        }
        if (preg_match('/^(\d+)\s+(\d+)\/(\d+)$/', $qty, $m)) {
            return (int) $m[1] + ((int) $m[2] / max(1, (int) $m[3]));
        }
        if (preg_match('/^(\d+)\/(\d+)$/', $qty, $m)) {
            return (int) $m[1] / max(1, (int) $m[2]);
        }

        return (float) str_replace(',', '.', $qty);
    }

    private function format(float $value): string
    {
        $whole = (int) floor($value + 1e-9);
        $frac = $value - $whole;

        $fractions = ['' => 0.0, '¼' => 0.25, '⅓' => 1 / 3, '½' => 0.5, '⅔' => 2 / 3, '¾' => 0.75];
        foreach ($fractions as $symbol => $f) {
            if (abs($frac - $f) < 0.05) {
                if ($symbol === '') {
                    return $whole > 0 ? (string) $whole : '0';
                }

                return $whole > 0 ? $whole.$symbol : $symbol;
            }
        }
        if (abs($frac - 1.0) < 0.05) {
            return (string) ($whole + 1);
        }

        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }
}
