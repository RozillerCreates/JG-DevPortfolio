<?php
declare(strict_types=1);

/**
 * Pure PHP, zero-dependency, XSS-safe Markdown-lite renderer.
 * Supports: headings (#, ##, ###), fenced code blocks (```), inline code (`),
 * bold (**), italic (*), unordered lists (- / *), ordered lists (1.),
 * blockquotes (>), horizontal rules (---), and safe links ([text](url)).
 */

function render_markdown_inline(string $escapedLine): string
{
    // 1. Protect inline code spans first
    $codeTokens = [];
    $escapedLine = (string) preg_replace_callback('/`([^`\n]+)`/', static function (array $m) use (&$codeTokens): string {
        $key = '%%INLINECODE_' . count($codeTokens) . '%%';
        $codeTokens[$key] = '<code>' . $m[1] . '</code>';
        return $key;
    }, $escapedLine);

    // 2. Safe links: [label](url)
    $escapedLine = (string) preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function (array $m): string {
        $label = $m[1];
        // Decode &amp; inside URL attribute safely before protocol check
        $rawUrl = html_entity_decode($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if (preg_match('#^(https?://|mailto:|/|\#)#i', $rawUrl) !== 1) {
            return $label;
        }
        $safeUrl = htmlspecialchars($rawUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $isExternal = preg_match('#^https?://#i', $rawUrl) === 1;
        $attrs = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
        return '<a href="' . $safeUrl . '"' . $attrs . '>' . $label . '</a>';
    }, $escapedLine);

    // 3. Bold (**text**) and Italic (*text*)
    $escapedLine = (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escapedLine);
    $escapedLine = (string) preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $escapedLine);

    // 4. Restore inline code spans
    if ($codeTokens !== []) {
        $escapedLine = strtr($escapedLine, $codeTokens);
    }

    return $escapedLine;
}

function render_markdown(string $markdown): string
{
    $normalized = str_replace(["\r\n", "\r"], "\n", trim($markdown));
    if ($normalized === '') {
        return '';
    }

    // Escape all raw HTML first — guarantees XSS safety
    $escaped = htmlspecialchars($normalized, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Extract fenced code blocks before line-by-line parsing
    $codeBlocks = [];
    $escaped = (string) preg_replace_callback('/```([a-zA-Z0-9_+-]*)\n([\s\S]*?)```/', static function (array $m) use (&$codeBlocks): string {
        $lang = strtolower(trim($m[1]));
        $code = rtrim($m[2], "\n");
        $langBadge = $lang !== '' ? '<span class="code-lang">' . $lang . '</span>' : '';
        $classAttr = $lang !== '' ? ' class="lang-' . $lang . '"' : '';
        $key = '%%CODEBLOCK_' . count($codeBlocks) . '%%';
        $codeBlocks[$key] = '<div class="code-wrap">' . $langBadge . '<pre><code' . $classAttr . '>' . $code . '</code></pre></div>';
        return "\n" . $key . "\n";
    }, $escaped);

    $lines = explode("\n", $escaped);
    $html = [];
    $inUl = false;
    $inOl = false;
    $inQuote = false;
    $paragraph = [];

    $flushParagraph = static function () use (&$paragraph, &$html): void {
        if ($paragraph !== []) {
            $joined = implode('<br>', array_map('render_markdown_inline', $paragraph));
            $html[] = '<p>' . $joined . '</p>';
            $paragraph = [];
        }
    };

    $closeListsAndQuote = static function () use (&$inUl, &$inOl, &$inQuote, &$html): void {
        if ($inUl) {
            $html[] = '</ul>';
            $inUl = false;
        }
        if ($inOl) {
            $html[] = '</ol>';
            $inOl = false;
        }
        if ($inQuote) {
            $html[] = '</blockquote>';
            $inQuote = false;
        }
    };

    foreach ($lines as $line) {
        $trimmed = trim($line);

        // Blank line closes open blocks
        if ($trimmed === '') {
            $flushParagraph();
            $closeListsAndQuote();
            continue;
        }

        // Code block placeholder
        if (isset($codeBlocks[$trimmed])) {
            $flushParagraph();
            $closeListsAndQuote();
            $html[] = $codeBlocks[$trimmed];
            continue;
        }

        // Horizontal rule
        if (preg_match('/^([-*_]){3,}$/', $trimmed) === 1) {
            $flushParagraph();
            $closeListsAndQuote();
            $html[] = '<hr>';
            continue;
        }

        // Headings (#, ##, ###)
        if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            $closeListsAndQuote();
            $level = strlen($m[1]);
            // Map # -> h2, ## -> h2, ### -> h3 inside article/project prose for semantic hierarchy
            $tag = $level === 3 ? 'h3' : 'h2';
            $html[] = '<' . $tag . '>' . render_markdown_inline($m[2]) . '</' . $tag . '>';
            continue;
        }

        // Blockquote (&gt; because raw HTML was escaped)
        if (preg_match('/^&gt;\s?(.*)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            if ($inUl) {
                $html[] = '</ul>';
                $inUl = false;
            }
            if ($inOl) {
                $html[] = '</ol>';
                $inOl = false;
            }
            if (!$inQuote) {
                $html[] = '<blockquote>';
                $inQuote = true;
            }
            $html[] = '<p>' . render_markdown_inline($m[1]) . '</p>';
            continue;
        }

        // Unordered list
        if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            if ($inOl) {
                $html[] = '</ol>';
                $inOl = false;
            }
            if ($inQuote) {
                $html[] = '</blockquote>';
                $inQuote = false;
            }
            if (!$inUl) {
                $html[] = '<ul>';
                $inUl = true;
            }
            $html[] = '<li>' . render_markdown_inline($m[1]) . '</li>';
            continue;
        }

        // Ordered list
        if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            if ($inUl) {
                $html[] = '</ul>';
                $inUl = false;
            }
            if ($inQuote) {
                $html[] = '</blockquote>';
                $inQuote = false;
            }
            if (!$inOl) {
                $html[] = '<ol>';
                $inOl = true;
            }
            $html[] = '<li>' . render_markdown_inline($m[1]) . '</li>';
            continue;
        }

        // Regular paragraph text
        $closeListsAndQuote();
        $paragraph[] = $trimmed;
    }

    $flushParagraph();
    $closeListsAndQuote();

    return implode("\n", $html);
}
