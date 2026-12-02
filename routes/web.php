<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['name' => 'LifeOS API', 'version' => 'v1', 'health' => '/up']));
