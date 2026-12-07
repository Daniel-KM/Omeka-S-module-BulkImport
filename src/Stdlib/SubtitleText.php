<?php declare(strict_types=1);

namespace BulkImport\Stdlib;

/**
 * Extract the text of the cues of a WebVTT or SubRip file.
 *
 * Copy:
 * @see \IiifSearch\Stdlib\SubtitleText
 */
final class SubtitleText
{
    public const MEDIA_TYPES = [
        'text/vtt',
        'application/x-subrip',
    ];

    /**
     * Get the text of the cues, one line by cue, without timings nor tags.
     */
    public static function fromString(string $content): string
    {
        $content = preg_replace('~^\xEF\xBB\xBF~', '', $content);
        $content = trim(strtr($content, ["\r\n" => "\n", "\r" => "\n"]));
        $cues = [];
        foreach (preg_split('~\n{2,}~', $content) as $block) {
            $lines = explode("\n", trim($block));
            // Header and metadata blocks of WebVTT.
            if (preg_match('~^(?:WEBVTT|NOTE|STYLE|REGION)\b~', $lines[0])) {
                continue;
            }
            $texts = [];
            $hasTiming = false;
            foreach ($lines as $line) {
                if (strpos($line, '-->') !== false) {
                    $hasTiming = true;
                    continue;
                }
                // The cue identifier or number is before the timing.
                if (!$hasTiming) {
                    continue;
                }
                // Html-like tags (<i>, <v Name>, <00:00:01.000>) and ass tags
                // ({\an8}).
                $line = preg_replace(['~<[^>]*>~', '~\{\\\\[^}]*\}~'], '', $line);
                $line = trim(html_entity_decode($line, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($line !== '') {
                    $texts[] = $line;
                }
            }
            if ($texts) {
                $cues[] = implode(' ', $texts);
            }
        }
        return implode("\n", $cues);
    }

    public static function fromFile(string $filepath): string
    {
        $content = is_readable($filepath) ? file_get_contents($filepath) : false;
        return $content === false ? '' : self::fromString($content);
    }
}
