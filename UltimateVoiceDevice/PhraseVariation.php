<?php
/** Select existing recordings; never request forced generation for variety. */
class UVPhraseVariation
{
    public static function key(array $response): string
    {
        $text = trim((string)($response['text'] ?? ''));
        return $text !== '' ? hash('sha256', $text) : (string)$response['file_id'];
    }

    public static function select(array $first, array $recent, callable $next): array
    {
        $best = $first;
        $rank = array_search(self::key($best), $recent, true);
        if ($rank === false || empty($first['from_cache'])) return $best;
        $deadline = microtime(true) + 3.0;
        for ($i = 0; $i < 4 && microtime(true) < $deadline; $i++) {
            $candidate = $next(max(1, (int)ceil($deadline - microtime(true))));
            if (!is_array($candidate)) break;
            $position = array_search(self::key($candidate), $recent, true);
            if ($position === false) return $candidate;
            // History is oldest first. If every option is recent, use the oldest.
            if ($position < $rank) { $best = $candidate; $rank = $position; }
        }
        return $best;
    }

    public static function remember(array $recent, array $response): array
    {
        $key = self::key($response);
        $recent = array_values(array_filter($recent, fn($v) => $v !== $key));
        $recent[] = $key;
        return array_slice($recent, -5);
    }
}
