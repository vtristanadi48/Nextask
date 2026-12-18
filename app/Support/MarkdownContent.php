<?php

namespace App\Support;

class MarkdownContent
{
    public static function normalizeInlineEmphasis(string $content): string
    {
        $normalizedContent = preg_replace_callback(
            '/(?<!\\\\)\*\*([^*\r\n]*?)\*\*/u',
            static function (array $matches): string {
                if (! preg_match('/^([ \t]*)(.*?)([ \t]*)$/u', $matches[1], $parts) || trim($parts[2]) === '') {
                    return $matches[0];
                }

                return $parts[1].'**'.$parts[2].'**'.$parts[3];
            },
            $content,
        );

        return $normalizedContent ?? $content;
    }
}
