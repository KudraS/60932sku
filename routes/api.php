<?php

use App\Http\Controllers\CategoryApiController;
use App\Http\Controllers\DishApiController;
use App\Http\Controllers\IngredientApiController;
use Illuminate\Support\Facades\Route;

Route::get('/dishes', [DishApiController::class, 'index']);
Route::get('/dishes/{id}', [DishApiController::class, 'show']);

Route::get('/categories', [CategoryApiController::class, 'index']);
Route::get('/categories/{id}', [CategoryApiController::class, 'show']);

Route::get('/ingredients', [IngredientApiController::class, 'index']);
Route::get('/ingredients/{id}', [IngredientApiController::class, 'show']);
