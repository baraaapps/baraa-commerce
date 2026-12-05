<?php

use Illuminate\Support\Facades\Route;

// Storefront home lives in routes/store.php (worker 2).

// Module routes — each module owns its file; required only when it exists
// so the app keeps booting while modules are still being built.
foreach (['store', 'catalog', 'checkout', 'vendor', 'admin', 'auth'] as $module) {
    $file = __DIR__.'/'.$module.'.php';
    if (file_exists($file)) {
        require $file;
    }
}
