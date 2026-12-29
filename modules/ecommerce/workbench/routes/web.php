<?php

use Illuminate\Support\Facades\Route;

// The package has no public site, while the admin layout links to `/`.
Route::redirect('/', '/'.config('app.admin_prefix', 'admin').'/ecommerce/orders');
