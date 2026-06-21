<?php

// Renders a compiled template with a data array. Warnings/notices are suppressed
// during rendering (missing keys -> '') so blank loop-item templates render cleanly.
class Renderer
{
    private Compiler $compiler;
    private string $base;

    public function __construct(Compiler $compiler, string $base = '')
    {
        $this->compiler = $compiler;
        $this->base = $base;
    }

    // Render $templatePath with $data. Registers an active render context so nested
    // blocks (bcms_render_child) can recurse; restores the previous context after.
    public function render(string $templatePath, ?array $data = null): string
    {
        $prev  = $GLOBALS['__bcms_ctx'] ?? null;
        $depth = ($prev['depth'] ?? 0) + 1;
        $GLOBALS['__bcms_ctx'] = ['base' => $this->base, 'renderer' => $this, 'depth' => $depth];
        try {
            if ($depth > BCMS_MAX_DEPTH) return '';
            $compiledPath = $this->compiler->compile($templatePath);
            $level = error_reporting();
            error_reporting($level & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);
            $html = (static function (string $__file, ?array $__data) {
                ob_start();
                include $__file;
                return ob_get_clean();
            })($compiledPath, $data);
            error_reporting($level);
            return $html;
        } finally {
            $GLOBALS['__bcms_ctx'] = $prev;
        }
    }
}
