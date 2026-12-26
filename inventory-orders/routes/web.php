<?php
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => response()->json(['service' => 'Inventory Orders', 'health' => '/up', 'api' => '/api']));
