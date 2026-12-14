<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactVisitRequest;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\ContactVisit;
use App\Models\Representative;
use App\Models\Scopes\BranchScope;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactVisitController extends Controller
{
    protected function authorizeVisitsView(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user && (
                $user->hasRole('admin')
                || $user->hasRole('مدير النظام')
                || $user->can('contacts.upcoming_visits_report.view')
                || $user->can('contacts.customers.view')
                || $user->can('contacts.view')
            ),
            403,
            'غير مصرح لك بالوصول إلى تقرير الزيارات القادمة.'
        );
    }

    /**
     * تقرير الزيارات القادمة والمتابعات
     */
    public function index(Request $request): Response|StreamedResponse
    {
        $this->authorizeVisitsView($request);

        $user     = $request->user();
        $today    = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $in7Days  = Carbon::today()->addDays(7)->toDateString();

        $canViewAllBranches = $user->hasRole('admin')
            || $user->hasRole('مدير النظام')
            || $user->can('branches.view_all');

        // Base query: Active customers & both
        $baseQuery = Contact::query()
            ->whereIn('type', ['customer', 'both'])
            ->where('is_active', true);

        if (! $canViewAllBranches && $user->branch_id) {
            $userBranchId = (int) $user->branch_id;
            $baseQuery->where(function ($q) use ($userBranchId) {
                $q->whereNull('last_visit_branch_id')
                  ->orWhere('last_visit_branch_id', $userBranchId);
            });
        }

        // Global KPI cards across accessible customers
        $kpiQuery = clone $baseQuery;
        $kpis = [
            'overdue_count'         => (clone $kpiQuery)->whereNotNull('next_visit_date')->whereDate('next_visit_date', '<', $today)->count(),
            'today_count'           => (clone $kpiQuery)->whereDate('next_visit_date', '=', $today)->count(),
            'upcoming_7_days_count' => (clone $kpiQuery)->whereDate('next_visit_date', '>=', $tomorrow)->whereDate('next_visit_date', '<=', $in7Days)->count(),
            'no_appointment_count'  => (clone $kpiQuery)->whereNull('next_visit_date')->count(),
        ];

        // Apply filters
        $filteredQuery = clone $baseQuery;

        if ($search = trim((string) $request->input('search', ''))) {
            $filteredQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $visitStatus = $request->input('visit_status', 'all');
        match ($visitStatus) {
            'overdue'         => $filteredQuery->whereNotNull('next_visit_date')->whereDate('next_visit_date', '<', $today),
            'today'           => $filteredQuery->whereDate('next_visit_date', '=', $today),
            'upcoming_7_days' => $filteredQuery->whereDate('next_visit_date', '>=', $tomorrow)->whereDate('next_visit_date', '<=', $in7Days),
            'scheduled'       => $filteredQuery->whereNotNull('next_visit_date'),
            'no_appointment'  => $filteredQuery->whereNull('next_visit_date'),
            default           => null,
        };

        if ($groupId = $request->input('contact_group_id')) {
            $filteredQuery->where('contact_group_id', $groupId);
        }

        if ($repId = $request->input('representative_id')) {
            $filteredQuery->where('representative_id', $repId);
        }

        if ($branchId = $request->input('branch_id')) {
            if ($canViewAllBranches || (int) $branchId === (int) $user->branch_id) {
                $filteredQuery->where('last_visit_branch_id', $branchId);
            }
        }

        if ($dateFrom = $request->input('date_from')) {
            $filteredQuery->whereDate('next_visit_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $filteredQuery->whereDate('next_visit_date', '<=', $dateTo);
        }

        $filteredQuery
            ->with([
                'group:id,name',
                'representative:id,name',
                'lastVisitBranch:id,name',
            ])
            ->withMax([
                'saleOrders as last_sale_date' => fn ($q) => $q->withoutGlobalScope(BranchScope::class),
            ], 'date')
            ->orderByRaw('CASE WHEN next_visit_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('next_visit_date', 'asc')
            ->orderBy('id', 'desc');

        if ($request->input('export') === 'csv') {
            return $this->exportCsv($filteredQuery, $today);
        }

        $allowedPerPage = [10, 15, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 15;
        }

        $visits = $filteredQuery->paginate($perPage)->withQueryString();
        $visits->getCollection()->transform(fn (Contact $contact) => $this->formatContactRow($contact, $today));

        $branchesQuery = Branch::where('is_active', true)->orderBy('name');
        if (! $canViewAllBranches && $user->branch_id) {
            $branchesQuery->where('id', $user->branch_id);
        }

        return Inertia::render('Contacts/Reports/UpcomingVisits', [
            'visits'          => $visits,
            'kpis'            => $kpis,
            'groups'          => ContactGroup::whereIn('type', ['customer', 'both'])->orderBy('name')->get(['id', 'name']),
            'representatives' => Representative::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'branches'        => $branchesQuery->get(['id', 'name']),
            'defaultBranchId' => $user->branch_id,
            'filters'         => $request->only([
                'search',
                'visit_status',
                'contact_group_id',
                'representative_id',
                'branch_id',
                'date_from',
                'date_to',
                'per_page',
            ]),
            'can' => [
                'log_visit' => $user->hasRole('admin')
                    || $user->hasRole('مدير النظام')
                    || $user->can('contacts.upcoming_visits_report.view')
                    || $user->can('contacts.create')
                    || $user->can('contacts.customers.view'),
            ],
        ]);
    }

    /**
     * تسجيل زيارة / تحديد موعد قادم لعميل
     */
    public function store(StoreContactVisitRequest $request, Contact $contact): RedirectResponse
    {
        abort_unless($contact->isCustomer(), 422, 'تسجيل الزيارات متاح للعملاء فقط.');

        $user = $request->user();
        $validated = $request->validated();

        $canViewAllBranches = $user->hasRole('admin')
            || $user->hasRole('مدير النظام')
            || $user->can('branches.view_all');

        $branchId = $validated['branch_id'] ?? $contact->last_visit_branch_id ?? $user->branch_id;
        if (! $canViewAllBranches && $user->branch_id && $branchId && (int) $branchId !== (int) $user->branch_id) {
            abort(403, 'غير مصرح لك بتسجيل زيارة لفرع آخر.');
        }

        DB::transaction(function () use ($contact, $validated, $branchId, $user) {
            $visit = ContactVisit::create([
                'contact_id'         => $contact->id,
                'branch_id'          => $branchId,
                'representative_id'  => $validated['representative_id'] ?? $contact->representative_id,
                'user_id'            => $user->id,
                'visited'            => $validated['visited'],
                'visit_date'         => $validated['visited'] ? ($validated['visit_date'] ?? now()->toDateString()) : null,
                'visit_notes'        => $validated['visit_notes'] ?? null,
                'next_visit_date'    => $validated['next_visit_date'],
                'next_visit_notes'   => $validated['next_visit_notes'] ?? null,
                'follow_up_interval' => $validated['follow_up_interval'] ?? null,
                'follow_up_unit'     => $validated['follow_up_unit'] ?? null,
            ]);

            $updates = [
                'next_visit_date'      => $visit->next_visit_date?->toDateString(),
                'next_visit_notes'     => $visit->next_visit_notes,
                'last_visit_branch_id' => $branchId,
            ];

            if ($visit->visited && $visit->visit_date) {
                $updates['last_visit_date'] = $visit->visit_date->toDateString();
            }

            if (! empty($validated['representative_id'])) {
                $updates['representative_id'] = $validated['representative_id'];
            }

            $contact->update($updates);
        });

        return redirect()->back()->with('success', 'تم تسجيل الزيارة وتحديث الموعد القادم بنجاح.');
    }

    /**
     * استعراض سجل الزيارات التاريخي للعميل (JSON)
     */
    public function history(Request $request, Contact $contact): JsonResponse
    {
        $this->authorizeVisitsView($request);

        $visits = $contact->visits()
            ->with([
                'branch:id,name',
                'representative:id,name',
                'user:id,name',
            ])
            ->latest('id')
            ->get()
            ->map(fn (ContactVisit $v) => [
                'id'                 => $v->id,
                'visited'            => (bool) $v->visited,
                'visit_date'         => $v->visit_date?->format('Y-m-d'),
                'visit_notes'        => $v->visit_notes,
                'next_visit_date'    => $v->next_visit_date?->format('Y-m-d'),
                'next_visit_notes'   => $v->next_visit_notes,
                'follow_up_interval' => $v->follow_up_interval,
                'follow_up_unit'     => $v->follow_up_unit,
                'branch_name'        => $v->branch?->name,
                'representative_name'=> $v->representative?->name,
                'user_name'          => $v->user?->name,
                'created_at'         => $v->created_at?->format('Y-m-d H:i'),
            ]);

        return response()->json([
            'contact' => [
                'id'   => $contact->id,
                'name' => $contact->name,
                'code' => $contact->code,
            ],
            'visits' => $visits,
        ]);
    }

    protected function formatContactRow(Contact $contact, string $today): array
    {
        $nextDate = $contact->next_visit_date?->toDateString();
        $daysDiff = null;
        $statusKey = 'no_appointment';
        $remainingLabel = 'بدون موعد';

        if ($nextDate) {
            $daysDiff = Carbon::parse($today)->diffInDays(Carbon::parse($nextDate), false);
            if ($daysDiff < 0) {
                $statusKey = 'overdue';
                $remainingLabel = 'متأخر بـ ' . abs($daysDiff) . ' يوم';
            } elseif ($daysDiff === 0) {
                $statusKey = 'today';
                $remainingLabel = 'اليوم';
            } elseif ($daysDiff <= 7) {
                $statusKey = 'upcoming_7_days';
                $remainingLabel = 'باقي ' . $daysDiff . ' يوم';
            } else {
                $statusKey = 'scheduled';
                $remainingLabel = 'باقي ' . $daysDiff . ' يوم';
            }
        }

        $lastSale = $contact->last_sale_date
            ? Carbon::parse($contact->last_sale_date)->format('Y-m-d')
            : null;

        return [
            'id'                   => $contact->id,
            'name'                 => $contact->name,
            'code'                 => $contact->code,
            'phone'                => $contact->phone,
            'contact_group_id'     => $contact->contact_group_id,
            'group_name'           => $contact->group?->name,
            'representative_id'    => $contact->representative_id,
            'representative_name'  => $contact->representative?->name,
            'branch_id'            => $contact->last_visit_branch_id,
            'branch_name'          => $contact->lastVisitBranch?->name,
            'next_visit_date'      => $nextDate,
            'next_visit_notes'     => $contact->next_visit_notes,
            'last_visit_date'      => $contact->last_visit_date?->toDateString(),
            'last_sale_date'       => $lastSale,
            'days_remaining'       => $daysDiff,
            'visit_status_key'     => $statusKey,
            'remaining_label'      => $remainingLabel,
        ];
    }

    protected function exportCsv($query, string $today): StreamedResponse
    {
        return response()->streamDownload(function () use ($query, $today) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'تاريخ المتابعة / الزيارة القادمة',
                'المتبقي',
                'العميل',
                'معرف الاتصال',
                'الموبايل',
                'مجموعة العملاء',
                'المندوب',
                'الفرع',
                'ملاحظة الزيارة القادمة',
                'تاريخ آخر زيارة',
                'تاريخ آخر بيع',
            ]);

            foreach ($query->cursor() as $contact) {
                $row = $this->formatContactRow($contact, $today);
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], [
                    $row['next_visit_date'] ?? '-',
                    $row['remaining_label'],
                    $row['name'],
                    $row['code'] ?? '-',
                    $row['phone'] ?? '-',
                    $row['group_name'] ?? '-',
                    $row['representative_name'] ?? '-',
                    $row['branch_name'] ?? '-',
                    $row['next_visit_notes'] ?? '',
                    $row['last_visit_date'] ?? '-',
                    $row['last_sale_date'] ?? '-',
                ]));
            }

            fclose($handle);
        }, 'upcoming-visits-' . $today . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }
}
