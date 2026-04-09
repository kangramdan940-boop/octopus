<?php declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchManagementController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $branches = Branch::query()
            ->with(['company'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($q2) use ($q): void {
                    $q2->where('name', 'like', "%{$q}%")
                        ->orWhere('id', $q);
                })->orWhereHas('company', function ($q3) use ($q): void {
                    $q3->where('name', 'like', "%{$q}%");
                });
            })
            ->orderBy('company_id')
            ->orderBy('name')
            ->get();

        $companies = Company::query()->orderBy('name')->get();

        return view('admin.branches.index', [
            'branches' => $branches,
            'companies' => $companies,
            'q' => $q,
        ]);
    }

    public function create()
    {
        $companies = Company::query()->orderBy('name')->get();

        return view('admin.branches.create', [
            'companies' => $companies,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $companyId = (int) $data['company_id'];

        $request->validate([
            'name' => [
                Rule::unique('branches', 'name')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
        ]);

        Branch::query()->create([
            'company_id' => $companyId,
            'name' => (string) $data['name'],
        ]);

        return redirect()->route('admin.branches.index')->with('status', 'Branch berhasil dibuat.');
    }

    public function edit(Branch $branch)
    {
        $companies = Company::query()->orderBy('name')->get();

        return view('admin.branches.edit', [
            'branch' => $branch,
            'companies' => $companies,
        ]);
    }

    public function update(Request $request, Branch $branch)
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $companyId = (int) $data['company_id'];

        $request->validate([
            'name' => [
                Rule::unique('branches', 'name')
                    ->ignore($branch->id)
                    ->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
        ]);

        $branch->fill([
            'company_id' => $companyId,
            'name' => (string) $data['name'],
        ])->save();

        return redirect()->route('admin.branches.index')->with('status', 'Branch berhasil diupdate.');
    }

    public function destroy(Branch $branch)
    {
        $branch->delete();

        return redirect()->route('admin.branches.index')->with('status', 'Branch berhasil dihapus.');
    }
}