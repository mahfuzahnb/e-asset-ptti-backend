<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $role = $request->query('role');
        $includeDeleted = $request->boolean('include_deleted');
        $onlyDeleted = $request->boolean('only_deleted');
        $perPage = $request->query('limit', 10);
        $all = $request->boolean('all'); // Tambahkan parameter 'all'

        $query = User::with('employee');

        if ($onlyDeleted) {
            $query->onlyTrashed();
        } elseif ($includeDeleted) {
            $query->withTrashed();
        }

        if ($search) {
            $query->search($search);
        }

        if ($role) {
            $query->byRole($role);
        }

        $query->orderBy('created_at', 'desc');

        // Jika parameter 'all' true, return semua data tanpa pagination
        if ($all) {
            $users = $query->get();

            return response()->json([
                'success' => true,
                'data' => $users, // Langsung return array users
            ]);
        }

        // Jika tidak, gunakan pagination seperti biasa
        $users = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users, // Return paginated data
        ]);
    }

    /** Create */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_employee' => 'required|exists:employees,id',
            'username' => 'required|string|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,manager,user',
            'is_active' => 'boolean',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = $validated['is_active'] ?? true;

        $user = User::create($validated)->load('employee');

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user,
        ], 201);
    }

    /** Show */
    public function show($id)
    {
        $user = User::withTrashed()->with('employee')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    /** Update */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'id_employee' => 'required|exists:employees,id',
            'username' => 'required|string|unique:users,username,' . $user->id,
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:admin,manager,user',
            'is_active' => 'boolean',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);
        $user->load('employee');

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user,
        ]);
    }

    /** Soft delete */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->trashed()) {
            return response()->json([
                'success' => false,
                'message' => 'User already archived',
            ], 400);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User archived successfully',
        ]);
    }

    /** Restore */
    public function restore($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        return response()->json([
            'success' => true,
            'message' => 'User restored successfully',
            'data' => $user->load('employee'),
        ]);
    }

    /** Permanent delete */
    public function forceDestroy($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $username = $user->username;
        $user->forceDelete();

        return response()->json([
            'success' => true,
            'message' => "User '{$username}' permanently deleted",
        ]);
    }

    /** Stats */
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total' => User::withTrashed()->count(),
                'active' => User::count(),
                'archived' => User::onlyTrashed()->count(),
                'by_role' => [
                    'admin' => User::where('role', 'admin')->count(),
                    'manager' => User::where('role', 'manager')->count(),
                    'user' => User::where('role', 'user')->count(),
                ],
            ],
        ]);
    }

    /** Bulk actions */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:archive,restore,delete',
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        $action = $validated['action'];
        $userIds = $validated['user_ids'];

        $count = 0;

        if ($action === 'archive') {
            $count = User::whereIn('id', $userIds)->delete();
        } elseif ($action === 'restore') {
            $count = User::onlyTrashed()->whereIn('id', $userIds)->restore();
        } elseif ($action === 'delete') {
            $count = User::withTrashed()->whereIn('id', $userIds)->forceDelete();
        }

        return response()->json([
            'success' => true,
            'message' => "Successfully {$action}d {$count} users",
            'affected_count' => $count,
        ]);
    }
}
