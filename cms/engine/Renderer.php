<?php

// Renders a compiled template with a data array. Warnings/notices are suppressed
// during rendering (missing keys -> '') so blank loop-item templates render cleanly.
class Renderer
{
    private Compiler $compiler;

    public function __construct(Compiler $compiler)
    {
        $this->compiler = $compiler;
    }

    // Render $templatePath with $data. If $data is null, the template's @defaults
    // are used.
    public function render(string $templatePath, ?array $data = null): string
    {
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
    }
}
