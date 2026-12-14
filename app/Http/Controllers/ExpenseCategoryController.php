<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseCategoryRequest;
use App\Http\Requests\UpdateExpenseCategoryRequest;
use App\Models\Account;
use App\Models\ExpenseCategory;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseCategoryController extends Controller
{
    public function index(Request $request): Response|StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->can('expenses.categories.view'), 403, 'غير مصرح لك بعرض فئات المصاريف.');

        $query = ExpenseCategory::query()
            ->with('account:id,code,name,name_ar')
            ->withCount('expenses');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('account', fn ($aq) => $aq
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%")
                    );
            });
        }

        $sortBy  = $request->input('sort_by', 'name');
        $sortDir = strtolower((string) $request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy === 'code') {
            $query->leftJoin('accounts', 'expense_categories.account_id', '=', 'accounts.id')
                ->select('expense_categories.*')
                ->orderBy('accounts.code', $sortDir)
                ->orderBy('expense_categories.name', 'asc');
        } else {
            $query->orderBy('name', $sortDir);
        }

        if ($request->filled('export') && in_array($request->input('export'), ['csv', 'excel'], true)) {
            return $this->exportCategories($query->get(), $request->input('export'));
        }

        $perPage = in_array((int) $request->input('per_page', 25), [10, 15, 25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;

        $categories = $query->paginate($perPage)->withQueryString();

        $expenseAccounts = Account::query()
            ->where('type', 'expense')
            ->where('is_active', true)
            ->where('is_header', false)
            ->where('is_parent', false)
            ->doesntHave('children')
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_ar']);

        return Inertia::render('Expenses/Categories/Index', [
            'categories'      => $categories,
            'expenseAccounts' => $expenseAccounts,
            'filters'         => [
                'search'   => $request->input('search', ''),
                'sort_by'  => $sortBy,
                'sort_dir' => $sortDir,
                'per_page' => $perPage,
            ],
            'can' => [
                'create' => (bool) $user->can('expenses.categories.create'),
                'edit'   => (bool) $user->can('expenses.categories.edit'),
                'delete' => (bool) $user->can('expenses.categories.delete'),
            ],
        ]);
    }

    public function store(StoreExpenseCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            ExpenseCategory::create([
                'name'       => trim($validated['name']),
                'account_id' => $validated['account_id'] ?? null,
                'is_active'  => $validated['is_active'] ?? true,
            ]);
        });

        return back()->with('success', 'تم إضافة فئة المصاريف بنجاح.');
    }

    public function update(UpdateExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($expenseCategory, $validated) {
            $expenseCategory->update([
                'name'       => trim($validated['name']),
                'account_id' => $validated['account_id'] ?? null,
                'is_active'  => $validated['is_active'] ?? $expenseCategory->is_active,
            ]);
        });

        return back()->with('success', 'تم تحديث فئة المصاريف بنجاح.');
    }

    public function destroy(Request $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        abort_unless($request->user()?->can('expenses.categories.delete'), 403, 'غير مصرح لك بحذف فئات المصاريف.');

        try {
            DB::transaction(function () use ($expenseCategory) {
                $expenseCategory->delete();
            });
        } catch (DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', 'تم حذف فئة المصاريف بنجاح.');
    }

    private function exportCategories($rows, string $format): StreamedResponse
    {
        $filename = 'expense_categories_' . date('Y-m-d') . ($format === 'excel' ? '.xls' : '.csv');
        $sanitize = static function ($val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'" . $str;
            }
            return $str;
        };

        return response()->streamDownload(function () use ($rows, $sanitize) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['اسم الفئة', 'كود الفئة', 'الحساب المحاسبي', 'الحالة']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $sanitize($row->name),
                    $sanitize($row->account?->code ?? '—'),
                    $sanitize($row->account ? ($row->account->name_ar ?: $row->account->name) : 'غير مربوط'),
                    $row->is_active ? 'نشط' : 'معطل',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => $format === 'excel'
                ? 'application/vnd.ms-excel; charset=UTF-8'
                : 'text/csv; charset=UTF-8',
        ]);
    }
}
