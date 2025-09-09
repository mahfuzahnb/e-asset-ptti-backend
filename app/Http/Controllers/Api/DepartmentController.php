<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class DepartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 10);
            $perPage = min($perPage, 100); // Limit max items per page
            
            $query = Department::query();

            // Handle soft deletes filter
            if ($request->has('trashed')) {
                switch ($request->get('trashed')) {
                    case 'only':
                        $query->onlyTrashed();
                        break;
                    case 'with':
                        $query->withTrashed();
                        break;
                    default:
                        // Default: only active (non-trashed) records
                        break;
                }
            }

            // Search functionality
            if ($request->filled('search')) {
                $searchTerm = $request->get('search');
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'ILIKE', '%' . $searchTerm . '%')
                      ->orWhere('description', 'ILIKE', '%' . $searchTerm . '%');
                });
            }

            // Order by name
            $query->orderBy('name', 'asc');

            // Paginate results
            $departments = $query->paginate($perPage);

            return response()->json($departments);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch departments',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:100|unique:departments,name',
                'description' => 'nullable|string|max:1000',
            ], [
                'name.required' => 'Department name is required',
                'name.unique' => 'Department name already exists',
                'name.max' => 'Department name cannot exceed 100 characters',
                'description.max' => 'Description cannot exceed 1000 characters',
            ]);

            $department = Department::create($validated);

            return response()->json([
                'message' => 'Department created successfully',
                'data' => $department
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id): JsonResponse
    {
        try {
            $query = Department::query();
            
            // Handle soft deletes for show
            if ($request->has('trashed') && $request->get('trashed') === 'with') {
                $query->withTrashed();
            }

            $department = $query->findOrFail($id);

            return response()->json([
                'data' => $department
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Department not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Department $department): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:100|unique:departments,name,' . $department->id,
                'description' => 'nullable|string|max:1000',
            ], [
                'name.required' => 'Department name is required',
                'name.unique' => 'Department name already exists',
                'name.max' => 'Department name cannot exceed 100 characters',
                'description.max' => 'Description cannot exceed 1000 characters',
            ]);

            $department->update($validated);

            return response()->json([
                'message' => 'Department updated successfully',
                'data' => $department->fresh()
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Soft delete the specified resource from storage.
     */
    public function destroy(Department $department): JsonResponse
    {
        try {
            // Check if department has related data (employees, etc.)
            // You can add additional checks here if needed
            // if ($department->employees()->count() > 0) {
            //     return response()->json([
            //         'message' => 'Cannot delete department with active employees'
            //     ], 422);
            // }

            $department->delete(); // This will soft delete if using SoftDeletes trait

            return response()->json([
                'message' => 'Department moved to trash successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Restore the specified soft-deleted resource.
     */
    public function restore($id): JsonResponse
    {
        try {
            $department = Department::onlyTrashed()->findOrFail($id);
            $department->restore();

            return response()->json([
                'message' => 'Department restored successfully',
                'data' => $department->fresh()
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Trashed department not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to restore department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Permanently delete the specified resource from storage.
     */
    public function forceDelete($id): JsonResponse
    {
        try {
            $department = Department::onlyTrashed()->findOrFail($id);
            
            // Additional checks before permanent deletion
            // if ($department->employees()->withTrashed()->count() > 0) {
            //     return response()->json([
            //         'message' => 'Cannot permanently delete department with employee history'
            //     ], 422);
            // }

            $department->forceDelete();

            return response()->json([
                'message' => 'Department permanently deleted'
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Trashed department not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to permanently delete department',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get count of departments by status
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = [
                'active' => Department::count(),
                'trashed' => Department::onlyTrashed()->count(),
                'total' => Department::withTrashed()->count()
            ];

            return response()->json([
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch department statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk restore multiple departments
     */
    public function bulkRestore(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:departments,id'
            ]);

            $count = Department::onlyTrashed()
                ->whereIn('id', $validated['ids'])
                ->restore();

            return response()->json([
                'message' => "Successfully restored {$count} departments"
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to restore departments',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk force delete multiple departments
     */
    public function bulkForceDelete(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer'
            ]);

            $departments = Department::onlyTrashed()
                ->whereIn('id', $validated['ids'])
                ->get();

            if ($departments->isEmpty()) {
                return response()->json([
                    'message' => 'No trashed departments found with the provided IDs'
                ], 404);
            }

            $count = 0;
            foreach ($departments as $department) {
                $department->forceDelete();
                $count++;
            }

            return response()->json([
                'message' => "Successfully deleted {$count} departments permanently"
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete departments',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}