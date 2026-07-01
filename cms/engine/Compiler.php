<?php

// Compiles block-cms template source (a Blade-ish DSL) into cached PHP.
class Compiler
{
    private string $cacheDir;
    private ?string $base;

    public function __construct(string $cacheDir, ?string $base = null)
    {
        $this->cacheDir = rtrim($cacheDir, '/');
        $this->base = $base !== null ? rtrim($base, '/') : null;
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }
    }

    // Compile a template file if stale; return the compiled PHP file path.
    public function compile(string $templatePath): string
    {
        $compiledPath = $this->cacheDir . '/' . md5($templatePath) . '.php';
        $compiledMtime = file_exists($compiledPath) ? filemtime($compiledPath) : false;
        $fresh = $compiledMtime !== false && $compiledMtime >= filemtime($templatePath);
        if ($fresh && $this->base !== null) {
            foreach (bcms_block_component_refs($this->base, $templatePath) as $dep) {
                if (is_file($dep) && filemtime($dep) > $compiledMtime) { $fresh = false; break; }
            }
        }
        if (!$fresh) {
            $php = $this->compileString(file_get_contents($templatePath));
            file_put_contents($compiledPath, $php);
        }
        return $compiledPath;
    }

    public function compileString(string $source): string
    {
        $s = $source;

        // 1. Strip comments.
        $s = preg_replace('/\{\{--.*?--\}\}/s', '', $s);

        // 1b. Expand @component includes first, so any editable directives inside
        // a component compile against the caller's scope (field keys derive from
        // the caller's prop expressions and round-trip into the block's data bag).
        // Each component <style> is hoisted behind a per-page bcms_style_once guard.
        if ($this->base !== null) {
            $s = bcms_expand_components(
                $this->base,
                $s,
                static function (string $ref, string $style): string {
                    return '<?php if (bcms_style_once(' . var_export($ref, true) . ')): ?>'
                        . $style . '<?php endif; ?>';
                }
            );
        }

        // 2. Extract @defaults([ ... ]).
        $defaults = '[]';
        if (preg_match('/@defaults\s*\(\s*(\[.*?\])\s*\)\s*/s', $s, $m)) {
            $defaults = trim($m[1]);
            $s = str_replace($m[0], '', $s);
        }

        // 2b. Extract @options([ ... ]) — declares per-block settings (edited in
        // the editor's settings dialog). Unlike @defaults this holds nested arrays
        // (choices), so match balanced brackets. Each entry is
        // ['key'=>, 'label'=>, 'type'=>'select|text|number|checkbox', 'default'=>, 'choices'=>[...]].
        $options = '[]';
        if (preg_match('/@options\s*\(\s*(\[(?:[^\[\]]++|(?1))*\])\s*\)\s*/s', $s, $m)) {
            $options = trim($m[1]);
            $s = str_replace($m[0], '', $s);
        }

        // 2c. @inline — a role marker for discovery only; it emits no markup.
        $s = preg_replace('/@inline\b[ \t]*\r?\n?/', '', $s, 1);

        // 3. Loops (no nesting in v1): closure + hidden blank template.
        $s = preg_replace_callback(
            '/@foreach\s*\(\s*(.+?)\s+as\s+(\$\w+)\s*\)(.*?)@endforeach/s',
            function ($mm) {
                $listExpr = trim($mm[1]);
                $itemVar  = $mm[2];
                $body     = $this->compileInline($mm[3]);
                $name     = $this->fieldName($listExpr);
                $fn       = '$__r_' . substr(md5($listExpr . $itemVar), 0, 8);
                return
                    '<?php ' . $fn . ' = function (' . $itemVar . ') { ?>' . $body . '<?php }; ?>'
                    . '<div class="bcms-loop" data-loop="' . $name . '">'
                    . '<?php foreach ((' . $listExpr . ' ?? []) as ' . $itemVar . '): ?>'
                    . '<div class="bcms-item"><?php ' . $fn . '(' . $itemVar . '); ?></div>'
                    . '<?php endforeach; ?>'
                    . '<template data-loop-item><div class="bcms-item"><?php '
                    . '$GLOBALS[\'__bcms_skeleton\'] = true; ' . $fn . '([]); $GLOBALS[\'__bcms_skeleton\'] = false; '
                    . '?></div></template>'
                    . '</div>';
            },
            $s
        );

        // 3b. @slot($var) / @slot($var, ['name','group/*']) — a droppable region of
        // nested blocks. Children live in $var (an array of {block,data}); each is
        // rendered recursively via bcms_render_child. The optional second arg is a
        // PHP array literal of accepted refs/globs, baked into data-slot-accept.
        $s = preg_replace_callback(
            '/@slot\s*\(\s*\$(\w+)\s*(?:,\s*(\[[^\]]*\]))?\s*\)/s',
            function ($m) {
                $var = $m[1];
                $accept = '';
                if (!empty($m[2]) && preg_match_all('/[\'"]([^\'"]+)[\'"]/', $m[2], $am)) {
                    $accept = implode(',', $am[1]);
                }
                $acceptAttr = $accept !== '' ? ' data-slot-accept="' . $accept . '"' : '';
                return '<div class="bcms-slot" data-slot="' . $var . '"' . $acceptAttr . '>'
                    . '<?php foreach (($' . $var . ' ?? []) as $__c): ?>'
                    . '<?= bcms_render_child($__c) ?>'
                    . '<?php endforeach; ?>'
                    . '</div>';
            },
            $s
        );

        // 4. Inline directives + interpolation on remaining content.
        $s = $this->compileInline($s);

        // 4b. When the block declares @options, decorate its root [data-block]
        // element: a data-opt-<key> attribute per option (current value — also the
        // CSS hook presentational options style against, and the value the editor
        // reads back on save) plus a hidden JSON schema the settings dialog builds
        // from. Both render from the option vars/defaults, so they stay in sync.
        if ($options !== '[]') {
            $s = $this->injectOptions($s);
        }

        // 5. Header: option schema + defaults (seeded with option defaults) + extract.
        $header = '<?php $__options = ' . $options . '; $__defaults = ' . $defaults . ';'
            . ' foreach ($__options as $__o) { if (is_array($__o) && isset($__o[\'key\'])'
            . ' && !array_key_exists($__o[\'key\'], $__defaults)) { $__defaults[$__o[\'key\']] = $__o[\'default\'] ?? \'\'; } }'
            . ' extract((($__data ?? null) ?? $__defaults) ?? [], EXTR_SKIP); ?>' . "\n";

        return $header . $s;
    }

    // Decorate the block's root [data-block] element with its options: a
    // data-opt-<key> attribute per option, and a hidden schema carrier the editor
    // reads. Runs on the first opening tag bearing data-block (the block root,
    // which is static HTML by convention).
    private function injectOptions(string $s): string
    {
        $attrs = '<?php foreach ($__options as $__o) {'
            . ' if (!is_array($__o) || !isset($__o[\'key\'])) continue;'
            . ' $__k = $__o[\'key\']; $__v = $$__k ?? ($__o[\'default\'] ?? \'\');'
            . ' echo \' data-opt-\' . $__k . \'="\' . e(is_bool($__v) ? ($__v ? \'true\' : \'false\') : $__v) . \'"\';'
            . ' } ?>';
        $carrier = '<script type="application/json" class="bcms-options">'
            . '<?php echo json_encode([\'schema\' => $__options],'
            . ' JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>';

        return preg_replace_callback(
            '/<[a-zA-Z][^>]*\bdata-block\s*=\s*("|\')[^"\']*\1[^>]*>/s',
            static function ($m) use ($attrs, $carrier) {
                return substr($m[0], 0, -1) . $attrs . '>' . $carrier;
            },
            $s,
            1
        );
    }

    // Compile field directives and interpolation (not loop structures).
    private function compileInline(string $s): string
    {
        // @image(expr) — alt is its own data key (<srcKey>_alt) so an edited alt
        // survives a re-render from stored data.
        $s = preg_replace_callback('/@image\s*\(\s*(.+?)\s*\)/s', function ($m) {
            $expr = trim($m[1]);
            $alt  = $this->altExpr($expr);
            $altMarker = $alt === "''" ? '' : ' data-alt-field="' . $this->fieldName($alt) . '"';
            $altAttr   = $alt === "''" ? '""' : '"<?= e(' . $alt . ') ?>"';
            return '<img class="bcms-image" data-field="' . $this->fieldName($expr) . '"'
                . $altMarker . ' data-type="image" src="<?= e(' . $expr . ') ?>" alt=' . $altAttr . '>';
        }, $s);

        // @rich(expr) — unescaped HTML region
        $s = preg_replace_callback('/@rich\s*\(\s*(.+?)\s*\)/s', function ($m) {
            $expr = trim($m[1]);
            return '<div class="bcms-rich" data-field="' . $this->fieldName($expr)
                . '" data-type="rich"><?= ' . $expr . ' ?></div>';
        }, $s);

        // @link(textExpr, urlExpr) — both the text and url keys are recorded so the
        // link round-trips back to data (data-field=url key, data-text-field=text key).
        $s = preg_replace_callback('/@link\s*\(\s*(.+?)\s*,\s*(.+?)\s*\)/s', function ($m) {
            $text = trim($m[1]);
            $url  = trim($m[2]);
            return '<a class="bcms-link" data-field="' . $this->fieldName($url)
                . '" data-text-field="' . $this->fieldName($text)
                . '" data-type="link" href="<?= e(' . $url . ') ?>"><?= e(' . $text . ') ?></a>';
        }, $s);

        // {!! raw !!}
        $s = preg_replace('/\{!!\s*(.+?)\s*!!\}/s', '<?= $1 ?>', $s);

        // {{ expr }} — escaped editable text
        $s = preg_replace_callback('/\{\{\s*(.+?)\s*\}\}/s', function ($m) {
            $expr = trim($m[1]);
            return '<span class="bcms-text" data-field="' . $this->fieldName($expr)
                . '" data-type="text"><?= e(' . $expr . ') ?></span>';
        }, $s);

        return $s;
    }

    // Build the alt-text expression for an @image source expression by appending
    // "_alt" to its data key: $logo -> ($logo_alt ?? ''), $i['image'] ->
    // ($i['image_alt'] ?? ''). Returns "''" when no key can be derived (alt="").
    private function altExpr(string $expr): string
    {
        if (preg_match('/^(.*)\[\s*[\'"](\w+)[\'"]\s*\]$/s', $expr, $m)) {
            return '(' . $m[1] . "['" . $m[2] . "_alt'] ?? '')";
        }
        if (preg_match('/^\$(\w+)$/', $expr, $m)) {
            return '($' . $m[1] . "_alt ?? '')";
        }
        return "''";
    }

    // Derive a human field name from an expression: prefer the last ['key'],
    // else the last $var, else 'field'.
    private function fieldName(string $expr): string
    {
        if (preg_match_all('/\[[\'"](\w+)[\'"]\]/', $expr, $m) && $m[1]) {
            return end($m[1]);
        }
        if (preg_match_all('/\$(\w+)/', $expr, $m) && $m[1]) {
            return end($m[1]);
        }
        return 'field';
    }
}
