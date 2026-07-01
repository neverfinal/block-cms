<?php
// Block-template linter. Surfaces authoring mistakes that silently lose a user's
// content at save/render time, so an agent editing blocks gets a loud signal
// instead of a page that quietly drops edits. Pure analysis: it changes no
// rendering behavior and is not loaded on the serving path — run it from the
// tests (see robustness_test.php). Relies on bcms_field_name() from page.php,
// which mirrors Compiler::fieldName so the linter keys fields exactly as the
// editor will.

// Lint a block template's source; return a list of human-readable warnings
// (empty when clean).
function bcms_lint_block_source(string $src, ?string $base = null): array
{
    $warnings = [];

    // Expand @component includes first so field-key analysis sees the caller-keyed
    // markers a real render would (drop component styles — they carry no fields).
    if ($base !== null) {
        $src = bcms_expand_components($base, $src, static fn(string $r, string $st): string => '');
    }

    // Mirror the compiler's front matter handling: comments and the @defaults /
    // @options array literals are not markup and must not be scanned for fields.
    $src = (string)preg_replace('/\{\{--.*?--\}\}/s', '', $src);

    $optionKeys = [];
    if (preg_match('/@options\s*\(\s*(\[(?:[^\[\]]++|(?1))*\])\s*\)/s', $src, $m)) {
        if (preg_match_all('/[\'"]key[\'"]\s*=>\s*[\'"](\w+)[\'"]/', $m[1], $km)) {
            $optionKeys = $km[1];
        }
        $src = str_replace($m[0], '', $src);
    }
    if (preg_match('/@defaults\s*\(\s*(\[.*?\])\s*\)/s', $src, $m)) {
        $src = str_replace($m[0], '', $src);
    }

    // Slot names live in the same data bag as top-level fields.
    $slotNames = [];
    if (preg_match_all('/@slot\s*\(\s*\$(\w+)/', $src, $sm)) {
        $slotNames = $sm[1];
    }

    // Each @foreach body is its own field scope (the editor extracts loop-item
    // fields per item). Pull loop bodies out; what remains is the block scope.
    $loopNames = [];
    $loopScopes = [];
    $blockSrc = (string)preg_replace_callback(
        '/@foreach\s*\(\s*(.+?)\s+as\s+(\$\w+)\s*\)(.*?)@endforeach/s',
        static function ($mm) use (&$loopNames, &$loopScopes) {
            $name = bcms_field_name(trim($mm[1]));
            $loopNames[]  = $name;
            $loopScopes[] = ["loop '$name'", $mm[3]];
            return '';
        },
        $src
    );

    $scopes = array_merge([['block', $blockSrc]], $loopScopes);

    $topLevelFields = [];
    foreach ($scopes as $i => [$label, $scopeSrc]) {
        $fields = bcms_lint_scope_fields($scopeSrc, $label, $warnings);
        $seen = [];
        foreach ($fields as $f) {
            if (isset($seen[$f])) {
                $warnings[] = "duplicate field key '$f' in $label — both edit the same value; one overwrites the other on save";
            }
            $seen[$f] = true;
        }
        if ($i === 0) $topLevelFields = array_keys($seen);
    }

    // @options values are written into the top-level data bag on save, so an
    // option key equal to any top-level field/loop/slot name overwrites it.
    $topKeys = array_merge($topLevelFields, $loopNames, $slotNames);
    foreach ($optionKeys as $ok) {
        if (in_array($ok, $topKeys, true)) {
            $warnings[] = "option key '$ok' collides with a field/loop/slot of the same name — the option value overwrites the edited content on save";
        }
    }

    return array_values(array_unique($warnings));
}

// Collect the editable field keys declared in one scope's source, warning about
// interpolations whose key can't be derived from a variable.
function bcms_lint_scope_fields(string $src, string $label, array &$warnings): array
{
    $names = [];

    if (preg_match_all('/@image\s*\(\s*(.+?)\s*\)/s', $src, $m)) {
        foreach ($m[1] as $e) $names[] = bcms_lint_field_name(trim($e), $label, 'image', $warnings);
    }
    if (preg_match_all('/@rich\s*\(\s*(.+?)\s*\)/s', $src, $m)) {
        foreach ($m[1] as $e) $names[] = bcms_lint_field_name(trim($e), $label, 'rich text', $warnings);
    }
    if (preg_match_all('/@link\s*\(\s*(.+?)\s*,\s*(.+?)\s*\)/s', $src, $m, PREG_SET_ORDER)) {
        foreach ($m as $mm) {
            $names[] = bcms_lint_field_name(trim($mm[2]), $label, 'link URL', $warnings);
            $names[] = bcms_lint_field_name(trim($mm[1]), $label, 'link text', $warnings);
        }
    }

    // {{ expr }} editable text — raw {!! !!} output is not an editable field.
    $plain = (string)preg_replace('/\{!!\s*.+?\s*!!\}/s', '', $src);
    if (preg_match_all('/\{\{\s*(.+?)\s*\}\}/s', $plain, $m)) {
        foreach ($m[1] as $e) $names[] = bcms_lint_field_name(trim($e), $label, 'text', $warnings);
    }

    return $names;
}

// Field key for an editable expression; warn when it can't be derived from a
// $variable or ['key'] (a computed interpolation becomes an editable field that
// can't round-trip and collides under the fallback name 'field').
function bcms_lint_field_name(string $expr, string $label, string $kind, array &$warnings): string
{
    $hasKey = (bool)preg_match('/\[[\'"]\w+[\'"]\]/', $expr);
    $hasVar = (bool)preg_match('/\$\w+/', $expr);
    if (!$hasKey && !$hasVar) {
        $warnings[] = "editable $kind `$expr` in $label has no \$variable — it becomes an editable field that can't round-trip; use a plain {{ \$var }} or output computed values with non-editable <?= ?>";
    }
    return bcms_field_name($expr);
}
