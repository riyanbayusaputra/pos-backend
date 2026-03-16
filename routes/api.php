<?php   


use App\Http\Controllers\Api\{
    CategoryController,
    ProductController,
    CustomerController,
    TransactionController
};

Route::apiResource('categories', CategoryController::class);
Route::apiResource('products', ProductController::class);
Route::apiResource('customers', CustomerController::class);
Route::apiResource('transactions', TransactionController::class);

// Laporan
Route::get('reports/summary', [TransactionController::class, 'summary']);


Route::get('reports/chart',   [TransactionController::class, 'chart']); // tambahkan ini