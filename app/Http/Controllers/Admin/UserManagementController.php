<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserIndexRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(AdminUserIndexRequest $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->validated();
        $query = User::query()
            ->withCount(['equipments', 'reservations']);

        if (isset($filters['q'])) {
            $search = $filters['q'];
            $query->where(function ($userQuery) use ($search): void {
                $userQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (isset($filters['state'])) {
            $query->where('is_active', $filters['state'] === 'active');
        }

        if (($filters['sort'] ?? 'newest') === 'oldest') {
            $query->orderBy('created_at')->orderBy('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $users = $query->paginate(12)->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);

        $user->loadCount(['equipments', 'reservations']);
        $equipments = $user->equipments()
            ->latest()
            ->paginate(10, ['*'], 'equipments_page');
        $reservations = $user->reservations()
            ->with('equipment')
            ->latest()
            ->paginate(10, ['*'], 'reservations_page');

        return view('admin.users.show', compact('user', 'equipments', 'reservations'));
    }

    public function deactivate(User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        DB::transaction(function () use ($user): void {
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize('deactivate', $locked);
            $locked->is_active = false;
            $locked->remember_token = null;
            $locked->save();

            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $locked->getKey())
                ->delete();
        });

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Le compte utilisateur a été désactivé.');
    }

    public function reactivate(User $user): RedirectResponse
    {
        Gate::authorize('reactivate', $user);

        DB::transaction(function () use ($user): void {
            $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize('reactivate', $locked);
            $locked->is_active = true;
            $locked->save();
        });

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'Le compte utilisateur a été réactivé.');
    }
}
