<?php
function JWTAutoload($classname)
{
    $prefix = 'Firebase\\JWT\\';
    $base_dir = APPPATH . 'third_party/php-jwt/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $classname, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($classname, $len);
    $filename = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (is_readable($filename)) {
        require $filename;
    }
}

spl_autoload_register('JWTAutoload', true, true);
