<?php

namespace App\Http\Controllers;

use App\Models\MedicalCenter;
use App\Models\OfficeAgent;
use App\Models\OfficeCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OfficeCaseController extends Controller
{
    /**
     * Display the Office Cases listing with summary totals and service filter tabs.
     */
    public function index(Request $request)
    {
        $activeType = $request->query('type', 'all');
        if ($activeType !== 'all' && !array_key_exists($activeType, OfficeCase::SERVICE_TYPES)) {
            $activeType = 'all';
        }

        $agentId = $request->query('agent_id');
        $filterAgent = $agentId ? OfficeAgent::find($agentId) : null;

        $baseQuery = OfficeCase::query();
        if ($activeType !== 'all') {
            $baseQuery->where('service_type', $activeType);
        }
        if ($filterAgent) {
            $baseQuery->where('agent_id', $filterAgent->id);
        }

        if ($filterAgent) {
            $agentReceivable = (float) $filterAgent->receivable_dues;
            $agentPayable = (float) $filterAgent->payable_dues;
            $agentNet = (float) $filterAgent->net_balance;
        } else {
            $agentReceivable = (float) OfficeAgent::where('is_active', true)->sum('receivable_dues');
            $agentPayable = (float) OfficeAgent::where('is_active', true)->sum('payable_dues');
            $agentNet = (float) OfficeAgent::where('is_active', true)->sum('net_balance');
        }

        $totalAdvance = (float) (clone $baseQuery)->sum('advance_amount');
        $totalRemaining = (float) (clone $baseQuery)->sum('remaining_amount');

        $stats = [
            'total_cases'      => (clone $baseQuery)->count(),
            'total_amount'     => $totalAdvance + $totalRemaining,
            'total_advance'    => $totalAdvance,
            'total_remaining'  => $totalRemaining,
            'agent_receivable' => $agentReceivable,
            'agent_payable'    => $agentPayable,
            'agent_net'        => $agentNet,
        ];

        $typeCountsQuery = OfficeCase::selectRaw('service_type, COUNT(*) as total');
        if ($filterAgent) {
            $typeCountsQuery->where('agent_id', $filterAgent->id);
        }
        $typeCounts = $typeCountsQuery
            ->groupBy('service_type')
            ->pluck('total', 'service_type')
            ->toArray();

        $totalAllCount = array_sum($typeCounts);
        $agents = $this->getAgentsList();

        return view('admin.office_cases.index', compact(
            'activeType',
            'filterAgent',
            'agents',
            'stats',
            'typeCounts',
            'totalAllCount'
        ));
    }

    /**
     * Server-side DataTables endpoint for Office Cases.
     */
    public function data(Request $request)
    {
        $columns = [
            0 => 'service_type',
            1 => 'client_name',
            2 => 'created_at',
            3 => 'advance_amount',
            4 => 'assigned_to',
        ];

        $query = OfficeCase::query();

        $serviceType = $request->input('service_type', 'all');
        if ($serviceType && $serviceType !== 'all' && array_key_exists($serviceType, OfficeCase::SERVICE_TYPES)) {
            $query->where('service_type', $serviceType);
        }

        $agentId = $request->input('agent_id');
        if ($agentId === 'unassigned') {
            $query->whereNull('agent_id');
        } elseif ($agentId) {
            $query->where('agent_id', $agentId);
        }

        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));
        $effectiveDateSql = "CASE
            WHEN service_type = 'wafid' THEN COALESCE(repeat_date, case_book_date, DATE(created_at))
            WHEN service_type = 'navtec' THEN COALESCE(test_date, DATE(created_at))
            WHEN service_type = 'tasheer' THEN COALESCE(appointment_date, DATE(created_at))
            ELSE DATE(created_at)
        END";
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $query->whereRaw("{$effectiveDateSql} >= ?", [$dateFrom]);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $query->whereRaw("{$effectiveDateSql} <= ?", [$dateTo]);
        }

        $rawSearch = $request->input('search.value');
        if (!is_string($rawSearch) && is_string($request->input('search'))) {
            $rawSearch = $request->input('search');
        }
        $search = trim((string) $rawSearch);
        if ($search !== '') {
            $this->applySearchFilter($query, $search);
        }

        $recordsTotal = OfficeCase::when(
            $serviceType && $serviceType !== 'all',
            fn($q) => $q->where('service_type', $serviceType)
        )->count();

        $recordsFiltered = (clone $query)->count();

        if ($request->has('order') && count($request->input('order'))) {
            $colIdx = (int) $request->input('order.0.column');
            $dir = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
            $orderCol = $columns[$colIdx] ?? 'id';
            $query->orderBy($orderCol, $dir);
        } else {
            $query->orderBy('id', 'desc');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 50);
        if ($length <= 0) {
            $length = 50;
        }

        $cases = $query->skip($start)->take($length)->get();

        $data = [];
        foreach ($cases as $case) {
            $data[] = [
                'id' => $case->id,
                'service_type' => $case->service_type,
                'service_label' => $case->service_label,
                'client_name' => $case->client_name,
                'passport_no' => $case->passport_no,
                'phone' => $case->phone,
                'details_html' => $this->formatDetailsHtml($case),
                'dates_html' => $this->formatDatesHtml($case),
                'advance_amount' => number_format((float) $case->advance_amount, 0),
                'remaining_amount' => number_format((float) $case->remaining_amount, 0),
                'raw_advance' => (float) $case->advance_amount,
                'raw_remaining' => (float) $case->remaining_amount,
                'agent_id' => $case->agent_id,
                'assigned_to' => $case->assigned_to,
                'assigned_to_dues' => number_format((float) $case->assigned_to_dues, 0),
                'settled_dues' => number_format((float) $case->settled_dues, 0),
                'pending_dues_formatted' => number_format($case->pending_dues, 0),
                'raw_total_dues' => (float) $case->assigned_to_dues,
                'raw_settled_dues' => (float) $case->settled_dues,
                'raw_dues' => $case->pending_dues,
                'dues_type' => $case->dues_type ?: 'receivable',
                'passport_photo' => $case->passport_photo ? asset($case->passport_photo) : null,
                'slip_photo' => $case->slip_photo ? asset($case->slip_photo) : null,
                'edit_url' => route('admin.office_cases.edit', $case->id),
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * Show the create form for a new Office Case.
     */
    public function create(Request $request)
    {
        $defaultType = $request->query('type', 'wafid');
        if (!array_key_exists($defaultType, OfficeCase::SERVICE_TYPES)) {
            $defaultType = 'wafid';
        }

        $medicalCenters = $this->getMedicalCenterSuggestions();
        $agents = $this->getAgentsList();

        return view('admin.office_cases.create', [
            'officeCase' => new OfficeCase(['service_type' => $defaultType]),
            'medicalCenters' => $medicalCenters,
            'agents' => $agents,
        ]);
    }

    /**
     * Store a newly created Office Case.
     */
    public function store(Request $request)
    {
        $validated = $this->validateCase($request);

        $validated['passport_photo'] = $this->handlePhotoUpload($request, 'passport_photo');
        $validated['slip_photo'] = $this->handlePhotoUpload($request, 'slip_photo');

        $officeCase = DB::transaction(function () use ($validated) {
            $case = OfficeCase::create($validated);

            if ($case->agent_id && (float) $case->assigned_to_dues > 0) {
                $agent = OfficeAgent::find($case->agent_id);
                if ($agent) {
                    $autoSettled = $agent->applyDuesDelta((float) $case->assigned_to_dues, $case->dues_type ?: 'receivable');
                    if ($autoSettled > 0) {
                        $case->settled_dues = min((float) $case->assigned_to_dues, $autoSettled);
                        $case->save();
                    }
                }
            }

            return $case;
        });

        return redirect()
            ->route('admin.office_cases.index')
            ->with('success', 'Office case added successfully.');
    }

    /**
     * Show the edit form for an existing Office Case.
     */
    public function edit($id)
    {
        $officeCase = OfficeCase::findOrFail($id);
        $medicalCenters = $this->getMedicalCenterSuggestions();
        $agents = $this->getAgentsList();

        return view('admin.office_cases.edit', compact('officeCase', 'medicalCenters', 'agents'));
    }

    /**
     * Update an existing Office Case.
     */
    public function update(Request $request, $id)
    {
        $officeCase = OfficeCase::findOrFail($id);
        $validated = $this->validateCase($request);

        $validated['passport_photo'] = $this->handlePhotoUpload(
            $request,
            'passport_photo',
            $officeCase->passport_photo
        );
        $validated['slip_photo'] = $this->handlePhotoUpload(
            $request,
            'slip_photo',
            $officeCase->slip_photo
        );

        // Reset reminder flags if the corresponding reminder date was changed
        if (
            array_key_exists('repeat_date', $validated) &&
            optional($officeCase->repeat_date)->format('Y-m-d') !== ($validated['repeat_date'] ?? null)
        ) {
            $validated['repeat_reminder_sent_at'] = null;
        }
        if (
            array_key_exists('test_date', $validated) &&
            optional($officeCase->test_date)->format('Y-m-d') !== ($validated['test_date'] ?? null)
        ) {
            $validated['test_reminder_sent_at'] = null;
        }
        if (
            array_key_exists('appointment_date', $validated) &&
            optional($officeCase->appointment_date)->format('Y-m-d') !== ($validated['appointment_date'] ?? null) &&
            Schema::hasColumn('office_cases', 'appointment_reminder_sent_at')
        ) {
            $validated['appointment_reminder_sent_at'] = null;
        }

        DB::transaction(function () use ($officeCase, $validated) {
            $oldAgentId = $officeCase->agent_id ? (int) $officeCase->agent_id : null;
            $oldPending = $officeCase->pending_dues;
            $oldSettled = (float) $officeCase->settled_dues;
            $oldType = $officeCase->dues_type ?: 'receivable';

            $newAgentId = !empty($validated['agent_id']) ? (int) $validated['agent_id'] : null;
            $newTotal = (float) $validated['assigned_to_dues'];
            $newType = $validated['dues_type'] ?: 'receivable';

            // Same agent & same dues_type: preserve settled_dues (clamped) and apply only pending difference
            if ($oldAgentId && $oldAgentId === $newAgentId && $oldType === $newType) {
                $clampedSettled = min($oldSettled, $newTotal);
                $validated['settled_dues'] = $clampedSettled;
                $officeCase->update($validated);

                $newPending = max(0, round($newTotal - $clampedSettled, 2));
                $diff = $newPending - $oldPending;

                if ($diff != 0.0) {
                    $agent = OfficeAgent::find($newAgentId);
                    if ($agent) {
                        $autoSettled = $agent->applyDuesDelta($diff, $newType);
                        if ($autoSettled > 0) {
                            $officeCase->settled_dues = min($newTotal, round($clampedSettled + $autoSettled, 2));
                            $officeCase->save();
                        }
                    }
                }
                return;
            }

            // Agent or dues_type changed: reverse unsettled pending dues from old agent and reset settled_dues
            if ($oldAgentId && $oldPending > 0) {
                $oldAgent = OfficeAgent::find($oldAgentId);
                if ($oldAgent) {
                    $oldAgent->applyDuesDelta(-$oldPending, $oldType);
                }
            }

            $validated['settled_dues'] = 0;
            $officeCase->update($validated);

            if ($newAgentId && $newTotal > 0) {
                $newAgent = OfficeAgent::find($newAgentId);
                if ($newAgent) {
                    $autoSettled = $newAgent->applyDuesDelta($newTotal, $newType);
                    if ($autoSettled > 0) {
                        $officeCase->settled_dues = min($newTotal, $autoSettled);
                        $officeCase->save();
                    }
                }
            }
        });

        return redirect()
            ->route('admin.office_cases.index')
            ->with('success', 'Office case updated successfully.');
    }

    /**
     * Settle (partially or fully) an individual case's dues and sync the linked agent balance.
     */
    public function settleDues(Request $request, $id)
    {
        $officeCase = OfficeCase::findOrFail($id);
        $pendingDues = $officeCase->pending_dues;

        if ($pendingDues <= 0) {
            return redirect()->back()->with('success', 'This case is already settled.');
        }

        $validated = $request->validate([
            'settle_amount' => 'required|numeric|min:0.01|max:' . $pendingDues,
        ]);

        $settleAmount = (float) $validated['settle_amount'];

        DB::transaction(function () use ($officeCase, $settleAmount) {
            $duesType = $officeCase->dues_type ?: 'receivable';
            $totalDues = (float) $officeCase->assigned_to_dues;

            $officeCase->settled_dues = min($totalDues, round((float) $officeCase->settled_dues + $settleAmount, 2));
            $officeCase->save();

            if ($officeCase->agent_id) {
                $agent = OfficeAgent::find($officeCase->agent_id);
                if ($agent) {
                    $agent->applyDuesDelta(-$settleAmount, $duesType);
                }
            }
        });

        return redirect()
            ->back()
            ->with('success', 'Case dues settled and agent balance updated.');
    }

    /**
     * Receive partial or full remaining payment from the client for an Office Case.
     */
    public function receivePayment(Request $request, $id)
    {
        $officeCase = OfficeCase::findOrFail($id);
        $remaining = (float) $officeCase->remaining_amount;

        if ($remaining <= 0) {
            return redirect()->back()->with('success', 'Client remaining amount is already paid.');
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0.01|max:' . $remaining,
        ]);

        $paidAmount = (float) $validated['paid_amount'];

        DB::transaction(function () use ($officeCase, $remaining, $paidAmount) {
            $officeCase->advance_amount = round((float) $officeCase->advance_amount + $paidAmount, 2);
            $officeCase->remaining_amount = max(0, round($remaining - $paidAmount, 2));
            $officeCase->save();
        });

        return redirect()
            ->back()
            ->with('success', 'Client payment recorded successfully.');
    }

    /**
     * Soft delete an Office Case.
     */
    public function destroy($id)
    {
        $officeCase = OfficeCase::findOrFail($id);

        DB::transaction(function () use ($officeCase) {
            $pendingDues = $officeCase->pending_dues;
            if ($officeCase->agent_id && $pendingDues > 0) {
                $agent = OfficeAgent::find($officeCase->agent_id);
                if ($agent) {
                    $agent->applyDuesDelta(-$pendingDues, $officeCase->dues_type ?: 'receivable');
                }
            }

            $officeCase->delete();
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Office case deleted successfully.',
        ]);
    }

    /**
     * Validate request input and normalize numeric defaults.
     */
    protected function validateCase(Request $request): array
    {
        $validated = $request->validate([
            'service_type' => ['required', Rule::in(array_keys(OfficeCase::SERVICE_TYPES))],
            'client_name' => 'required|string|max:150',
            'passport_no' => 'required|string|max:50',
            'phone' => 'nullable|string|max:30',
            'advance_amount' => 'nullable|numeric|min:0',
            'remaining_amount' => 'nullable|numeric|min:0',
            'agent_id' => 'nullable|integer|exists:office_agents,id',
            'assigned_to' => 'nullable|string|max:150',
            'assigned_to_dues' => 'nullable|numeric|min:0',
            'dues_type' => ['nullable', Rule::in(array_keys(OfficeCase::DUES_TYPES))],
            'lab_name' => 'nullable|string|max:150',
            'case_details' => 'nullable|string|max:2000',
            'case_book_date' => 'nullable|date',
            'repeat_date' => 'nullable|date',
            'trade' => 'nullable|string|max:150',
            'center_name' => 'nullable|string|max:150',
            'test_date' => 'nullable|date',
            'test_time' => 'nullable|string|max:20',
            'embassy' => 'nullable|string|max:150',
            'appointment_date' => 'nullable|date',
            'appointment_time' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:2000',
            'passport_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'slip_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $validated['advance_amount'] = $validated['advance_amount'] ?? 0;
        $validated['remaining_amount'] = $validated['remaining_amount'] ?? 0;
        $validated['assigned_to_dues'] = $validated['assigned_to_dues'] ?? 0;
        $validated['dues_type'] = $validated['dues_type'] ?: 'receivable';

        if (!empty($validated['agent_id'])) {
            $agent = OfficeAgent::find($validated['agent_id']);
            $validated['assigned_to'] = $agent ? $agent->name : null;
        } else {
            $validated['agent_id'] = null;
            $validated['assigned_to'] = null;
        }

        // Avoid overwriting existing file column keys with null during validation merge
        unset($validated['passport_photo'], $validated['slip_photo']);

        return $validated;
    }

    /**
     * Fetch active saved agents with their stored net balance from office_agents.
     */
    protected function getAgentsList()
    {
        return OfficeAgent::where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Save an uploaded image under public/uploads/office-cases and remove the old one if replaced.
     */
    protected function handlePhotoUpload(Request $request, string $field, ?string $existingPath = null): ?string
    {
        if (!$request->hasFile($field)) {
            return $existingPath;
        }

        $uploadDir = public_path('uploads/office-cases');
        if (!File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        if ($existingPath && File::exists(public_path($existingPath))) {
            File::delete(public_path($existingPath));
        }

        $file = $request->file($field);
        $fileName = $field . '_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $fileName);

        return 'uploads/office-cases/' . $fileName;
    }

    /**
     * Fetch existing medical center names for quick autocomplete suggestions.
     */
    protected function getMedicalCenterSuggestions()
    {
        return MedicalCenter::whereNotNull('medical_center')
            ->distinct()
            ->orderBy('medical_center')
            ->pluck('medical_center');
    }

    /**
     * Render concise single-line service-specific detail for the DataTable column.
     */
    protected function formatDetailsHtml(OfficeCase $case): string
    {
        $text = null;

        if ($case->service_type === 'wafid') {
            $text = $case->lab_name ?: $case->case_details;
        } elseif ($case->service_type === 'navtec') {
            $text = $case->trade ?: $case->center_name;
        } elseif ($case->service_type === 'tasheer') {
            $text = $case->embassy ?: $case->center_name;
        } else {
            $text = $case->case_details;
        }

        if (!$text) {
            return '<span class="text-muted">—</span>';
        }

        return '<span class="d-inline-block text-truncate text-dark-75" style="max-width: 100%; vertical-align: middle;" title="' .
            e($text) . '">' . e(Str::limit($text, 35)) . '</span>';
    }

    /**
     * Render concise single-line date with year for the DataTable column.
     */
    protected function formatDatesHtml(OfficeCase $case): string
    {
        if ($case->service_type === 'wafid') {
            if ($case->repeat_date) {
                return '<span class="text-danger font-weight-bold">Rep: ' . $case->repeat_date->format('d M Y') . '</span>';
            }
            if ($case->case_book_date) {
                return '<span class="text-muted">Book: ' . $case->case_book_date->format('d M Y') . '</span>';
            }
        } elseif ($case->service_type === 'navtec' && $case->test_date) {
            $time = $case->test_time ? ', ' . date('g:i A', strtotime($case->test_time)) : '';
            return '<span class="text-primary font-weight-bold">' . $case->test_date->format('d M Y') . e($time) . '</span>';
        } elseif ($case->service_type === 'tasheer' && $case->appointment_date) {
            $time = $case->appointment_time ? ', ' . date('g:i A', strtotime($case->appointment_time)) : '';
            return '<span class="text-info font-weight-bold">' . $case->appointment_date->format('d M Y') . e($time) . '</span>';
        }

        return $case->created_at
            ? '<span class="text-muted">' . $case->created_at->format('d M Y') . '</span>'
            : '<span class="text-muted">—</span>';
    }

    /**
     * Apply multi-term case search across client, phone, service, details, amounts, dates, and agent.
     */
    protected function applySearchFilter($query, string $search): void
    {
        $tokens = preg_split('/\s+/', trim($search)) ?: [];

        foreach ($tokens as $token) {
            if ($token === '') {
                continue;
            }

            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token);
            $like = "%{$escaped}%";
            $cleanPhone = preg_replace('/[\s\-+]/', '', $token);
            $cleanNumeric = preg_replace('/[,\s]/', '', $token);
            $idCandidate = ltrim($token, '#');

            $matchedServiceKeys = [];
            foreach (OfficeCase::SERVICE_TYPES as $key => $label) {
                if (stripos($key, $token) !== false || stripos($label, $token) !== false) {
                    $matchedServiceKeys[] = $key;
                }
            }

            $query->where(function ($q) use ($like, $cleanPhone, $cleanNumeric, $idCandidate, $matchedServiceKeys) {
                $q->where('client_name', 'like', $like)
                    ->orWhere('passport_no', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('lab_name', 'like', $like)
                    ->orWhere('center_name', 'like', $like)
                    ->orWhere('trade', 'like', $like)
                    ->orWhere('embassy', 'like', $like)
                    ->orWhere('assigned_to', 'like', $like)
                    ->orWhere('case_details', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereRaw("DATE_FORMAT(case_book_date, '%d %b %Y') LIKE ?", [$like])
                    ->orWhereRaw("DATE_FORMAT(repeat_date, '%d %b %Y') LIKE ?", [$like])
                    ->orWhereRaw("DATE_FORMAT(test_date, '%d %b %Y') LIKE ?", [$like])
                    ->orWhereRaw("DATE_FORMAT(appointment_date, '%d %b %Y') LIKE ?", [$like])
                    ->orWhereRaw("DATE_FORMAT(created_at, '%d %b %Y') LIKE ?", [$like])
                    ->orWhereHas('agent', function ($aq) use ($like) {
                        $aq->where('name', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    });

                if ($matchedServiceKeys) {
                    $q->orWhereIn('service_type', $matchedServiceKeys);
                }

                if ($cleanPhone !== '') {
                    $escapedPhone = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanPhone);
                    $q->orWhereRaw(
                        "REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), '-', ''), ' ', ''), '+', '') LIKE ?",
                        ["%{$escapedPhone}%"]
                    );
                }

                if ($idCandidate !== '' && ctype_digit($idCandidate)) {
                    $q->orWhere('id', (int) $idCandidate);
                }

                if ($cleanNumeric !== '' && is_numeric($cleanNumeric)) {
                    $numLike = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanNumeric) . '%';
                    $q->orWhereRaw('CAST(advance_amount AS CHAR) LIKE ?', [$numLike])
                        ->orWhereRaw('CAST(remaining_amount AS CHAR) LIKE ?', [$numLike])
                        ->orWhereRaw('CAST(assigned_to_dues AS CHAR) LIKE ?', [$numLike]);
                }
            });
        }
    }
}
