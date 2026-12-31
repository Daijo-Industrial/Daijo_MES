<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserSidebarAccessController extends Controller
{
    public function edit(Request $request, User $user, NavigationService $navigation)
    {
        $groups = $this->editableGroups($request, $user, $navigation);

        $sidebarOptions = $navigation->sidebarOptions();

        return view('admin.user_role_manager.sidebar-access', compact('user', 'groups', 'sidebarOptions'));
    }

    public function update(Request $request, User $user, NavigationService $navigation)
    {
        $groups = $this->editableGroups($request, $user, $navigation);
        $routes = collect($groups)->pluck('children')->flatten(1)->pluck('name')->unique()->all();
        $data = $request->validate([
            'store_moulding_mode' => ['nullable', Rule::in(['view', 'full'])],
            'feature_modes' => ['sometimes', 'array', function ($attribute, $value, $fail) use ($request) {
                $submitted = $request->input('feature_modes');
                if (is_array($submitted) && array_diff_key($submitted, config('sidebar-feature-access', []))) {
                    $fail('Ada menu yang belum mendukung pengaturan mode akses.');
                }
            }],
            'feature_modes.*' => ['required', Rule::in(['view', 'full'])],
            'extra' => ['sometimes', 'array', 'max:500'],
            'extra.*' => ['string', Rule::in(array_keys($navigation->sidebarOptions()))],
            'blocked' => ['sometimes', 'array', 'max:500'],
            'blocked.*' => ['string', Rule::in($routes)],
        ]);

        $previous = array_diff($user->blocked_sidebar_routes ?? [], $routes);
        $user->blocked_sidebar_routes = array_values(array_unique(array_merge($previous, $data['blocked'] ?? [])));
        $user->extra_sidebar_routes = array_values(array_unique($data['extra'] ?? []));
        $user->store_moulding_full_access = in_array('store-moulding.index', $user->extra_sidebar_routes, true)
            && ($data['store_moulding_mode'] ?? 'view') === 'full';
        $user->sidebar_feature_modes = array_intersect_key(
            $data['feature_modes'] ?? [],
            array_flip($user->extra_sidebar_routes)
        );
        $user->save();

        return back()->with('status', 'Akses sidebar berhasil disimpan.');
    }

    private function editableGroups(Request $request, User $user, NavigationService $navigation): array
    {
        $admin = $request->user();
        abort_if($user->isSuperuser() || $user->is($admin) || (! $admin->isSuperuser() && $user->can('manage-users-roles')), 403);

        $baseline = clone $user;
        $baseline->blocked_sidebar_routes = [];
        $baseline->extra_sidebar_routes = [];

        $groups = [];
        $seen = [];
        foreach ($navigation->getMenuGroups($baseline, true) as $group) {
            if ($group['label'] === 'System Administration') {
                continue;
            }
            $children = [];
            foreach ($group['children'] as $menu) {
                if (! isset($seen[$menu['name']])) {
                    $children[] = $menu;
                    $seen[$menu['name']] = true;
                }
            }
            if ($children) {
                $group['children'] = $children;
                $groups[] = $group;
            }
        }

        return $groups;
    }
}
