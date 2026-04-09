<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyManagementController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $companies = Company::query()
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($q2) use ($q): void {
                    $q2->where('name', 'like', "%{$q}%")
                        ->orWhere('id', $q);
                });
            })
            ->orderBy('name')
            ->get();

        return view('admin.companies.index', [
            'companies' => $companies,
            'q' => $q,
        ]);
    }

    public function create()
    {
        return view('admin.companies.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:companies,name'],
        ]);

        Company::query()->create([
            'name' => (string) $data['name'],
        ]);

        return redirect()->route('admin.companies.index')->with('status', 'Company berhasil dibuat.');
    }

    public function edit(Company $company)
    {
        return view('admin.companies.edit', [
            'company' => $company,
        ]);
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore($company->id)],
        ]);

        $company->fill([
            'name' => (string) $data['name'],
        ])->save();

        return redirect()->route('admin.companies.index')->with('status', 'Company berhasil diupdate.');
    }

    public function destroy(Company $company)
    {
        $company->delete();

        return redirect()->route('admin.companies.index')->with('status', 'Company berhasil dihapus.');
    }
}