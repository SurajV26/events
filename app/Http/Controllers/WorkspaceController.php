<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function show(Request $request, Company $company)
    {
        return view('company.dashboard', [
            'company' => $company,
            'permissions' => $request->user()->effectivePermissions(),
        ]);
    }
}
