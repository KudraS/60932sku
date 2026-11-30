<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryApiController;
use App\Http\Controllers\DishApiController;
use App\Http\Controllers\IngredientApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/dishes', [DishApiController::class, 'index']);
    Route::post('/categories', [CategoryApiController::class, 'store']);
    Route::post('/categories/{id}', [CategoryApiController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryApiController::class, 'destroy']);

    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::get('/dishes/{id}', [DishApiController::class, 'show']);

Route::get('/categories', [CategoryApiController::class, 'index']);
Route::get('/categories_total', [CategoryApiController::class, 'total']);
Route::get('/categories/{id}', [CategoryApiController::class, 'show']);

Route::get('/ingredients', [IngredientApiController::class, 'index']);
Route::get('/ingredients_total', [IngredientApiController::class, 'total']);
Route::get('/ingredients/{id}', [IngredientApiController::class, 'show']);
