<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $users = User::with('roles')->orderBy('name')->paginate(15);
        $roles = Role::orderBy('name')->get();

        if ($request->is('api/*')) {
            return response()->json([
                'data' => $users,
                'roles' => $roles,
            ]);
        }

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['role_id' => ['required', 'exists:roles,id']]);
        $role = Role::findOrFail($data['role_id']);

        abort_if($user->is($request->user()) && $role->slug !== 'admin', 422, __('ui.you_cannot_remove_admin'));

        $user->roles()->sync([$role->id]);

        if ($request->is('api/*')) {
            return response()->json(['data' => $user->fresh('roles')]);
        }

        return back()->with('success', __('ui.user_role_updated'));
    }
}
