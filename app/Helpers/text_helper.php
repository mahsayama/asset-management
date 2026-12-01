<?php

if (! function_exists('character_limiter')) {
    // Replaces CI4's version, which appends the ellipsis even when nothing was cut.
    function character_limiter(string $string, int $limit = 500, string $endChar = '&#8230;'): string
    {
        $string = trim(preg_replace('/\s+/', ' ', $string));
        $output = '';

        foreach (explode(' ', $string) as $word) {
            $output = ltrim($output . ' ' . $word);

            if (mb_strlen($output) >= $limit - 1) {
                break;
            }
        }

        return $output === $string ? $output : $output . $endChar;
    }
}
