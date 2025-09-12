<?php

use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\TypeController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\ItemStatusController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\StockDetailController;
use App\Http\Controllers\Api\ConsumableController;
use App\Http\Controllers\Api\ConsumableMovementController;
use App\Http\Controllers\Api\ConsumableDistributionController;
use App\Http\Controllers\Api\UnitController;
use Illuminate\Support\Facades\Route;

Route::apiResource('items', ItemController::class);
Route::apiResource('categories', CategoryController::class);
Route::apiResource('types', TypeController::class);
Route::apiResource('units', UnitController::class);

Route::apiResource('item-statuses', ItemStatusController::class);

Route::apiResource('locations', LocationController::class);

Route::prefix('stocks')->group(function () {
    Route::get('/', [StockController::class, 'index']);
    Route::get('/{stock}', [StockController::class, 'show']);
});

Route::apiResource('consumables', ConsumableController::class)->only(['index', 'show', 'update']);
Route::apiResource('consumable-movements', ConsumableMovementController::class)->only(['index', 'show']);

Route::prefix('stock-movements')->group(function () {
    Route::get('/', [StockMovementController::class, 'index']);
    Route::get('/{stockMovement}', [StockMovementController::class, 'show']);
});

Route::apiResource('stock-details', StockDetailController::class);

// Route::post('/consumables/{consumable}/distribute', [ConsumableDistributionController::class, 'store']);
Route::post('consumables/{consumable}/distribute', [ConsumableDistributionController::class, 'distribute']);
    Route::get('consumables/{consumable}/distribution-history', [ConsumableDistributionController::class, 'history']);
    Route::get('consumable-distributions', [ConsumableDistributionController::class, 'index']);
    

Route::get('types-all', [TypeController::class, 'all']);
Route::get('categories-all', [CategoryController::class, 'all']);
Route::get('items-all', [ItemController::class, 'all']);

// === DEPARTMENTS === //
Route::apiResource('departments', DepartmentController::class);
Route::prefix('departments')->group(function () {

    // Restore a soft-deleted department
    Route::post('{id}/restore', [DepartmentController::class, 'restore'])
        ->name('departments.restore');

    // Permanently delete a soft-deleted department
    Route::delete('{id}/force', [DepartmentController::class, 'forceDelete'])
        ->name('departments.force-delete');

    // Get department statistics
    Route::get('stats', [DepartmentController::class, 'stats'])
        ->name('departments.stats');

    // Bulk operations
    Route::prefix('bulk')->group(function () {

        // Bulk restore departments
        Route::post('restore', [DepartmentController::class, 'bulkRestore'])
            ->name('departments.bulk-restore');

        // Bulk force delete departments
        Route::delete('force-delete', [DepartmentController::class, 'bulkForceDelete'])
            ->name('departments.bulk-force-delete');
    });
});

// === EMPLOYEES === //
Route::prefix('employees')->group(function () {
    // Standard CRUD operations
    Route::get('/', [EmployeeController::class, 'index']); // GET /api/employees
    Route::post('/', [EmployeeController::class, 'store']); // POST /api/employees
    Route::get('/{id}', [EmployeeController::class, 'show']); // GET /api/employees/{id}
    Route::put('/{id}', [EmployeeController::class, 'update']); // PUT /api/employees/{id}
    Route::patch('/{id}', [EmployeeController::class, 'update']); // PATCH /api/employees/{id}
    
    // Soft delete operations
    Route::delete('/{id}', [EmployeeController::class, 'destroy']); // DELETE /api/employees/{id} (soft delete/archive)
    Route::patch('/{id}/restore', [EmployeeController::class, 'restore']); // PATCH /api/employees/{id}/restore
    Route::delete('/{id}/force', [EmployeeController::class, 'forceDestroy']); // DELETE /api/employees/{id}/force (permanent delete)
    
    // Additional utility routes
    Route::get('/stats/summary', [EmployeeController::class, 'stats']); // GET /api/employees/stats/summary
    Route::post('/bulk-action', [EmployeeController::class, 'bulkAction']); // POST /api/employees/bulk-action
});

// === USERS === //
Route::prefix('users')->group(function () {
    // Standard CRUD routes
    Route::get('/', [UserController::class, 'index']);           // GET /api/users
    Route::post('/', [UserController::class, 'store']);          // POST /api/users
    Route::get('/{id}', [UserController::class, 'show']);        // GET /api/users/{id}
    Route::put('/{id}', [UserController::class, 'update']);      // PUT /api/users/{id}
    Route::patch('/{id}', [UserController::class, 'update']);    // PATCH /api/users/{id}
    
    // Soft delete routes
    Route::delete('/{id}', [UserController::class, 'destroy']);          // DELETE /api/users/{id} (soft delete)
    Route::post('/{id}/restore', [UserController::class, 'restore']);    // POST /api/users/{id}/restore
    Route::delete('/{id}/force', [UserController::class, 'forceDestroy']); // DELETE /api/users/{id}/force (permanent delete)
    
    // Trashed users routes
    Route::get('/trashed/list', [UserController::class, 'trashed']);      // GET /api/users/trashed/list
    
    // Bulk operations
    Route::post('/bulk/restore', [UserController::class, 'bulkRestore']); // POST /api/users/bulk/restore
    Route::delete('/bulk/force', [UserController::class, 'bulkForceDestroy']); // DELETE /api/users/bulk/force
});

// === PURCHASES === //
Route::prefix('purchases')->group(function () {
    // CRUD utama
    Route::get('/', [PurchaseController::class, 'index']);      // list + search + filter
    Route::post('/', [PurchaseController::class, 'store']);     // create
    Route::get('/{purchase}', [PurchaseController::class, 'show']); // detail
    Route::put('/{purchase}', [PurchaseController::class, 'update']); // update

    // Soft delete
    Route::delete('/{purchase}', [PurchaseController::class, 'destroy']); // soft delete
    Route::post('/{id}/restore', [PurchaseController::class, 'restore']);    // restore soft deleted
    Route::delete('/{id}/force', [PurchaseController::class, 'forceDelete']); // permanent delete

    // Statistik
    Route::get('/statistics', [PurchaseController::class, 'statistics']); 

    // Dropdown item
    Route::get('/items/dropdown', [PurchaseController::class, 'getItems']); 
});

