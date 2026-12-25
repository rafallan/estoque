<?php

namespace App\Http\Middleware;

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Permission\Models\Permission;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $isAdmin = $user !== null && $user->hasRole('Admin');

        $permissionNames = RolesAndPermissionsSeeder::PERMISSIONS;
        if ($user !== null) {
            /** @var list<string> $dbPermissions */
            $dbPermissions = Permission::query()->pluck('name')->all();
            $permissionNames = array_values(array_unique([...$permissionNames, ...$dbPermissions]));
        }

        $can = [];
        foreach ($permissionNames as $permission) {
            $can[$permission] = $user !== null && ($isAdmin || $user->can($permission));
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'roles' => $user !== null ? $user->getRoleNames()->values()->all() : [],
                'is_admin' => $isAdmin,
                'can' => $can,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'venda_concluida' => fn () => $request->session()->get('venda_concluida'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
