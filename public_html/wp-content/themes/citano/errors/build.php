<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/inc/error-pages.php';
foreach (citano_error_catalog() as $code => $page) {
    $html = citano_error_static($code);
    if (!is_file(dirname(__DIR__).'/assets/'.$code.'.png') ||
        file_put_contents(__DIR__.'/'.$code.'.html', $html) !== strlen($html)) {
        throw new RuntimeException("Cannot build $code");
    }
}
