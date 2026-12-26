<?php
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => response()->json(['service' => 'CRM Pipeline', 'health' => '/up', 'api' => '/api']));
