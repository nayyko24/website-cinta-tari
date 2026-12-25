<?php
// Hanya untuk uji lokal: php -S localhost:8000 router.php
$p = strtolower(urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));
if (preg_match('#^/+(storage|includes|node_modules)(/|$)|^/+(config\.php|database\.sql|readme\.md|package.*\.json)#', $p) || str_contains($p, '..') || str_contains($p, '/.')) {
    http_response_code(403);
    exit('Dilarang');
}
return false;
