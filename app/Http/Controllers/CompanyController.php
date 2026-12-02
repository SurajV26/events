<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::with('admin')->withCount('staff')->orderBy('name')->orderBy('id')->paginate(15);

        return view('platform.companies', compact('companies'));
    }

    public function store(Request $request)
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => AccountInput::username($request->input('username'))]);
        }

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            ...AccountInput::rules(),
            ...Permission::rules(Permission::values()),
        ]);

        $company = DB::transaction(function () use ($data) {
            $slug = Str::slug(Str::limit($data['company_name'], 55, '')) ?: 'company';
            $company = Company::create([
                'name' => $data['company_name'],
                'slug' => $slug.'-'.strtolower(Str::random(10)),
            ]);

            $admin = new User([
                'name' => $data['name'],
                'username' => $data['username'],
                'password' => $data['password'],
            ]);
            $admin->role = Role::SubAdmin;
            $admin->permissions = $data['permissions'] ?? [];
            $company->users()->save($admin);

            return $company;
        });

        return redirect()->route('platform.companies.show', $company)
            ->with('status', 'Company and Sub Admin account created.');
    }

    public function show(Company $company)
    {
        $company->load('admin');
        $staff = $company->staff()->orderBy('name')->orderBy('id')->paginate(15);

        return view('platform.company', compact('company', 'staff'));
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate(Permission::rules(Permission::values()));
        $permissions = $data['permissions'] ?? [];

        DB::transaction(function () use ($company, $permissions) {
            $admin = $company->admin()->lockForUpdate()->firstOrFail();
            $revoked = array_diff($admin->effectivePermissions(), $permissions);
            $admin->permissions = $permissions;
            $admin->save();

            if ($revoked !== []) {
                $admin->staff()->eachById(function (User $staff) use ($permissions) {
                    $remaining = array_values(array_intersect($staff->permissions ?? [], $permissions));

                    if ($remaining !== $staff->permissions) {
                        $staff->permissions = $remaining;
                        $staff->save();
                    }
                });
            }
        }, attempts: 3);

        return redirect()->route('platform.companies.show', $company)
            ->with('status', 'Company permissions updated.');
    }
}
