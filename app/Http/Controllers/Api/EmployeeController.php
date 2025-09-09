<?php

// namespace App\Http\Controllers\Api;

// use App\Http\Controllers\Controller;
// use Illuminate\Http\Request;
// use App\Models\Employee;

// class EmployeeController extends Controller
// {
//     /**
//      * Display a listing of the resource.
//      */
//     public function index(Request $request)
//     {
//         // Ambil query parameter
//         $search = $request->query('search'); // search by name or position
//         $departmentId = $request->query('department'); // filter by department id

//         // Query builder
//         $query = Employee::with('department');

//         // Filter search
//         if ($search) {
//             $query->where(function ($q) use ($search) {
//                 $q->where('name', 'like', "%{$search}%")
//                     ->orWhere('position', 'like', "%{$search}%");
//             });
//         }

//         // Filter by department
//         if ($departmentId) {
//             $query->where('id_department', $departmentId);
//         }

//         // Pagination
//         $employees = $query->paginate(10);

//         return response()->json($employees);
//     }

//     /**
//      * Store a newly created resource in storage.
//      */
//     public function store(Request $request)
//     {
//         $validated = $request->validate([
//             'nik' => 'required|string|unique:employees,nik',
//             'name' => 'required|string|max:100',
//             'phone' => 'nullable|string|max:20',
//             'id_department' => 'required|exists:departments,id',
//             'position' => 'required|string|max:100',
//             'is_active' => 'boolean',
//         ]);
//         $employee = Employee::create($validated);
//         return response()->json($employee, 201);
//     }

//     /**
//      * Display the specified resource.
//      */
//     public function show(Employee $employee)
//     {
//         return response()->json($employee->load('department'));
//     }

//     /**
//      * Update the specified resource in storage.
//      */
//     public function update(Request $request, Employee $employee)
//     {
//         $validated = $request->validate([
//             'nik' => 'required|string|unique:employees,nik,' . $employee->id,
//             'name' => 'required|string|max:100',
//             'phone' => 'nullable|string|max:20',
//             'id_department' => 'required|exists:departments,id',
//             'position' => 'required|string|max:100',
//             'is_active' => 'boolean',
//         ]);
//         $employee->update($validated);
//         return response()->json($employee);
//     }

//     /**
//      * Remove the specified resource from storage.
//      */
//     public function destroy(Employee $employee)
//     {
//         $employee->delete();
//         return response()->json(null, 204);
//     }
// }





namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Employee;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            // Ambil query parameter
            $search = $request->query('search'); // search by name, nik, phone, or position
            $departmentId = $request->query('department'); // filter by department id
            $includeDeleted = $request->query('include_deleted') === 'true'; // include soft deleted
            $onlyDeleted = $request->query('only_deleted') === 'true'; // only soft deleted
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);

            // Query builder
            $query = Employee::with('department');

            // Handle soft deletes
            if ($onlyDeleted) {
                $query->onlyTrashed();
            } elseif ($includeDeleted) {
                $query->withTrashed();
            }
            // Default: only show non-deleted employees

            // Filter search - expanded to include NIK and phone
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('position', 'like', "%{$search}%");
                });
            }

            // Filter by department
            if ($departmentId) {
                $query->where('id_department', $departmentId);
            }

            // Order by created_at descending (newest first)
            $query->orderBy('created_at', 'desc');

            // Pagination
            $employees = $query->paginate($limit, ['*'], 'page', $page);

            return response()->json([
                'success' => true,
                'data' => $employees->items(),
                'current_page' => $employees->currentPage(),
                'last_page' => $employees->lastPage(),
                'per_page' => $employees->perPage(),
                'total' => $employees->total(),
                'from' => $employees->firstItem(),
                'to' => $employees->lastItem(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch employees: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'nik' => 'required|string|max:50|unique:employees,nik',
                'name' => 'required|string|max:100',
                'phone' => 'nullable|string|max:20',
                'id_department' => 'required|exists:departments,id',
                'position' => 'required|string|max:100',
                'is_active' => 'boolean',
            ]);

            // Set default value for is_active if not provided
            $validated['is_active'] = $validated['is_active'] ?? true;

            $employee = Employee::create($validated);
            $employee->load('department');

            return response()->json([
                'success' => true,
                'message' => 'Employee created successfully',
                'data' => $employee,
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create employee: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            // Find employee including soft deleted ones
            $employee = Employee::withTrashed()->with('department')->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $employee,
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found',
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch employee: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            // Find employee (only non-deleted ones can be updated)
            $employee = Employee::findOrFail($id);

            $validated = $request->validate([
                'nik' => 'required|string|max:50|unique:employees,nik,' . $employee->id,
                'name' => 'required|string|max:100',
                'phone' => 'nullable|string|max:20',
                'id_department' => 'required|exists:departments,id',
                'position' => 'required|string|max:100',
                'is_active' => 'boolean',
            ]);

            $employee->update($validated);
            $employee->load('department');

            return response()->json([
                'success' => true,
                'message' => 'Employee updated successfully',
                'data' => $employee,
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found',
            ], 404);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update employee: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Soft delete the specified resource (archive).
     */
    public function destroy($id)
    {
        try {
            $employee = Employee::findOrFail($id);
            
            // Check if employee is already deleted
            if ($employee->trashed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Employee is already archived',
                ], 400);
            }

            $employee->delete(); // Soft delete

            return response()->json([
                'success' => true,
                'message' => 'Employee archived successfully',
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found',
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to archive employee: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Restore a soft deleted employee.
     */
    public function restore($id)
    {
        try {
            $employee = Employee::onlyTrashed()->findOrFail($id);
            $employee->restore();
            $employee->load('department');

            return response()->json([
                'success' => true,
                'message' => 'Employee restored successfully',
                'data' => $employee,
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Archived employee not found',
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to restore employee: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Permanently delete the specified resource.
     */
    public function forceDestroy($id)
    {
        try {
            $employee = Employee::withTrashed()->findOrFail($id);
            
            // Store employee name for response message
            $employeeName = $employee->name;
            
            $employee->forceDelete(); // Permanent delete

            return response()->json([
                'success' => true,
                'message' => "Employee '{$employeeName}' permanently deleted",
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Employee not found',
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to permanently delete employee: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get employees statistics.
     */
    public function stats()
    {
        try {
            $stats = [
                'total' => Employee::withTrashed()->count(),
                'active' => Employee::count(),
                'archived' => Employee::onlyTrashed()->count(),
                'active_employees' => Employee::where('is_active', true)->count(),
                'inactive_employees' => Employee::where('is_active', false)->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch statistics: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk operations for employees.
     */
    public function bulkAction(Request $request)
    {
        try {
            $validated = $request->validate([
                'action' => 'required|in:archive,restore,delete',
                'employee_ids' => 'required|array|min:1',
                'employee_ids.*' => 'integer|exists:employees,id',
            ]);

            $action = $validated['action'];
            $employeeIds = $validated['employee_ids'];
            $count = 0;

            switch ($action) {
                case 'archive':
                    $employees = Employee::whereIn('id', $employeeIds)->get();
                    foreach ($employees as $employee) {
                        if (!$employee->trashed()) {
                            $employee->delete();
                            $count++;
                        }
                    }
                    $message = "Successfully archived {$count} employees";
                    break;

                case 'restore':
                    $employees = Employee::onlyTrashed()->whereIn('id', $employeeIds)->get();
                    foreach ($employees as $employee) {
                        $employee->restore();
                        $count++;
                    }
                    $message = "Successfully restored {$count} employees";
                    break;

                case 'delete':
                    $employees = Employee::withTrashed()->whereIn('id', $employeeIds)->get();
                    foreach ($employees as $employee) {
                        $employee->forceDelete();
                        $count++;
                    }
                    $message = "Successfully deleted {$count} employees permanently";
                    break;
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'affected_count' => $count,
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bulk operation failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}