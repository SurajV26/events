<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    public function index(Request $request, Company $company)
    {
        $manager = $request->user();
        $staff = $manager->staff()->orderBy('name')->orderBy('id')->paginate(15);
        $allowed = $manager->effectivePermissions();

        return view('company.staff', compact('company', 'staff', 'allowed'));
    }

    public function store(Request $request, Company $company)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => AccountInput::username($request->input('username'))]);
        }

        DB::transaction(function () use ($request, $company) {
            $manager = $this->lockManager($request, $company);
            $data = $request->validate([
                ...AccountInput::rules($company->id),
                ...Permission::rules($manager->effectivePermissions()),
            ]);

            $staff = new User([
                'name' => $data['name'],
                'username' => $data['username'],
                'password' => $data['password'],
            ]);
            $staff->role = Role::Staff;
            $staff->permissions = $data['permissions'] ?? [];
            $staff->company()->associate($company);
            $manager->staff()->save($staff);
        }, attempts: 3);

        return redirect()->route('company.staff.index', $company)->with('status', 'Staff account created.');
    }

    public function edit(Request $request, Company $company, string $staff)
    {
        $manager = $request->user();
        $member = $manager->staff()->findOrFail($staff);
        $allowed = $manager->effectivePermissions();

        return view('company.staff-edit', compact('company', 'member', 'allowed'));
    }

    public function update(Request $request, Company $company, string $staff)
    {
        DB::transaction(function () use ($request, $company, $staff) {
            $manager = $this->lockManager($request, $company);
            $member = $manager->staff()->findOrFail($staff);
            $data = $request->validate(Permission::rules($manager->effectivePermissions()));
            $member->permissions = $data['permissions'] ?? [];
            $member->save();
        }, attempts: 3);

        return redirect()->route('company.staff.index', $company)->with('status', 'Staff permissions updated.');
    }

    private function lockManager(Request $request, Company $company): User
    {
        return $company->admin()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
    }
}
