<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Role;
use App\Models\Tickets;
use App\Models\User;
use Illuminate\Support\Collection;
use App\Helpers\StorageHelper;

class ProfileController extends Controller
{
     public function profile()
    {
         /** @var \App\Models\User $user */        
            $user = Auth::user()->load('employee.position','employee.store','employee.department','employee');

        $roles = $user->getRoleNames();
         $allticket = Tickets::where('user_id', $user->id)
            ->count();
            $overdueticket = Tickets::where('user_id', $user->id)
            ->where('status', 'Overdue')
            ->count();
            $openticket = Tickets::where('user_id', $user->id)
            ->where('status', 'Open')
            ->count();
            $handled = Tickets::where('executor_id', $user->id)->count();

        $switchableRoles = $this->switchableRoles($user);

        return view('pages.profile',compact('switchableRoles','roles','allticket','user','overdueticket','openticket','handled'));
    }
   public function updateActiveRole(Request $request)
{
    $request->validate([
        'role' => 'required|string',
    ]);
         /** @var \App\Models\User $user */

            $user = Auth::user();
    if (! $this->switchableRoles($user)->contains($request->role)) {
        return redirect()->back()->with('error', 'Role is not available. Please contact the administrator.');
    }

    // Sync Spatie lebih dulu: bila gagal, active_role_bdtix tidak ikut berubah
    $user->syncRoles([$request->role]);
    $user->update(['active_role_bdtix' => $request->role]);

    return redirect()->back()->with('success', 'Active role updated successfully!');
}

    // Role milik user (all_roles_bdtix dari HRX) yang benar-benar ada di aplikasi ini
    private function switchableRoles(User $user): Collection
    {
        $available = Role::where('guard_name', 'web')
            ->whereIn('name', User::ACCESS_ROLES)
            ->pluck('name');

        return collect($user->all_roles_bdtix)->intersect($available)->unique()->values();
    }
}
