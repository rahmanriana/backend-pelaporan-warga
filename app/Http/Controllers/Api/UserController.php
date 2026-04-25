<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'data' => User::query()
                ->select(['id', 'name', 'email', 'no_hp', 'role', 'created_at'])
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function destroy(Request $request, User $user)
    {
        $authUser = $request->user();

        if ($authUser && $authUser->id === $user->id) {
            return response()->json([
                'message' => 'Tidak bisa menghapus akun sendiri.',
            ], 422);
        }

        if (($user->role ?? 'warga') !== 'warga') {
            return response()->json([
                'message' => 'Hanya akun warga yang bisa dihapus lewat menu ini.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }
}
