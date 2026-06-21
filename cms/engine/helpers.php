<?php
// Escape a value for safe HTML output. Null becomes ''.
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
