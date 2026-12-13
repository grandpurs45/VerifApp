<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Core/Autoloader.php';
\App\Core\Autoloader::register();
set_error_handler(static function(int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
foreach (['landing', 'landing_features'] as $view) {
    ob_start();
    require dirname(__DIR__).'/public/views/'.$view.'.php';
    $html = ob_get_clean();
    if (!str_contains($html, 'v'.\App\Core\AppVersion::current())) throw new RuntimeException('Version missing');
    if (str_contains($html, 'cdn.') || str_contains($html, 'fonts.googleapis') || stripos($html, 'indicateurs live') !== false) throw new RuntimeException('External dependency or fake live metric');
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    if ($xpath->query('//h1')->length !== 1 || $xpath->query('//form')->length !== 0) throw new RuntimeException('Unexpected page structure');
    foreach ($xpath->query('//*[@src or @href]') as $node) {
        foreach (['src', 'href'] as $attribute) {
            $url = $node->getAttribute($attribute);
            if (str_starts_with($url, '/assets/')) {
                $path = dirname(__DIR__).'/public'.parse_url($url, PHP_URL_PATH);
                if (!is_file($path)) throw new RuntimeException('Missing asset: '.$url);
                if (str_ends_with($path, '.png')) {
                    $size = getimagesize($path);
                    if ($size[0] !== 1200 || $size[1] !== 900) throw new RuntimeException('Unexpected showcase dimensions');
                }
            }
        }
        if ($node->getAttribute('target') === '_blank' && !str_contains($node->getAttribute('rel'), 'noopener')) throw new RuntimeException('Unsafe external link');
    }
    if ($view === 'landing' && ($xpath->query('//*[@role="tab"]')->length !== 3 || $xpath->query('//*[@role="tabpanel"]')->length !== 3 || $xpath->query('//dialog[@id="project-preview"]')->length !== 1)) throw new RuntimeException('Gallery incomplete');
}
restore_error_handler();
echo "OK: public project views, local assets, demo screenshots, version and accessible gallery structure\n";
