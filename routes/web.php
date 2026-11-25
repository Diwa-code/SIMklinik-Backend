<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'SIMKlinik API Server is running',
        'api_base_url' => url('/api'),
    ]);
});
