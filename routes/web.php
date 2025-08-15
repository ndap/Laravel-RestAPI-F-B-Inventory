<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Profile image route - direct file serving from storage
Route::get('/profile-image/{filename}', function ($filename) {
    // Validate filename format
    if (!preg_match('/^profile_[A-Z0-9-]+_\d+\.(jpg|jpeg|png|gif)$/i', $filename)) {
        abort(400, 'Invalid filename format');
    }
    
    // Use storage path directly (bypass symbolic link)
    $filePath = storage_path("app/public/profile-photos/$filename");
    
    if (!file_exists($filePath)) {
        abort(404, 'Profile image not found');
    }
    
    // Use response()->file() which handles file serving properly
    return response()->file($filePath, [
        'Cache-Control' => 'public, max-age=31536000',
        'Access-Control-Allow-Origin' => '*',
    ]);
});
