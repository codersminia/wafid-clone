<?php

namespace App\Http\Controllers;

use App\Models\PersonalVaultEntry;
use App\Models\PersonalVaultSettlement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PersonalVaultController extends Controller
{
    public function showSetupPin()
    {
        $user = Auth::user();

        if (!empty($user->vault_pin)) {
            return redirect()->route('admin.personal_vault.index');
        }

        return view('admin.personal_vault.setup_pin');
    }

    public function setupPin(Request $request)
    {
        $user = Auth::user();

        if (!empty($user->vault_pin)) {
            return redirect()->route('admin.personal_vault.index');
        }

        $request->validate([
            'account_password' => 'required|string',
            'vault_pin'        => 'required|string|min:4|max:20|confirmed',
        ], [
            'vault_pin.min'       => 'Vault PIN must be at least 4 characters.',
            'vault_pin.confirmed' => 'Vault PIN confirmation does not match.',
        ]);

        if (!Hash::check($request->account_password, $user->password)) {
            return back()
                ->withErrors(['account_password' => 'Your account password is incorrect.'])
                ->withInput();
        }

        $user->vault_pin = Hash::make($request->vault_pin);
        $user->save();

        $this->markVaultUnlocked($request, $user->id);

        return redirect()
            ->route('admin.personal_vault.index')
            ->with('success', 'Personal Vault PIN created and unlocked.');
    }

    public function showUnlock(Request $request)
    {
        $user = Auth::user();

        if (empty($user->vault_pin)) {
            return redirect()->route('admin.personal_vault.setup_pin');
        }

        $unlockedAt = $request->session()->get('personal_vault_unlocked_at');
        $unlockedUserId = $request->session()->get('personal_vault_user_id');

        if ($unlockedAt && (int) $unlockedUserId === (int) $user->id && (now()->timestamp - (int) $unlockedAt) <= 900) {
            return redirect()->route('admin.personal_vault.index');
        }

        $rateKey = $this->unlockRateKey($request, $user->id);
        $retryAfter = RateLimiter::tooManyAttempts($rateKey, 5)
            ? RateLimiter::availableIn($rateKey)
            : 0;

        return view('admin.personal_vault.unlock', compact('retryAfter'));
    }

    public function unlock(Request $request)
    {
        $user = Auth::user();

        if (empty($user->vault_pin)) {
            return redirect()->route('admin.personal_vault.setup_pin');
        }

        $rateKey = $this->unlockRateKey($request, $user->id);
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return back()->withErrors([
                'vault_pin' => "Too many wrong PIN attempts. Please wait {$seconds} seconds before trying again.",
            ]);
        }

        $request->validate([
            'vault_pin' => 'required|string',
        ]);

        if (!Hash::check($request->vault_pin, $user->vault_pin)) {
            RateLimiter::hit($rateKey, 60);
            return back()->withErrors([
                'vault_pin' => 'Incorrect Vault PIN.',
            ]);
        }

        RateLimiter::clear($rateKey);
        $this->markVaultUnlocked($request, $user->id);

        return redirect()->route('admin.personal_vault.index');
    }

    public function resetPin(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'account_password' => 'required|string',
            'vault_pin'        => 'required|string|min:4|max:20|confirmed',
        ], [
            'vault_pin.min'       => 'New Vault PIN must be at least 4 characters.',
            'vault_pin.confirmed' => 'New Vault PIN confirmation does not match.',
        ]);

        if (!Hash::check($request->account_password, $user->password)) {
            return back()
                ->withErrors(['reset_account_password' => 'Account password is incorrect.'])
                ->with('open_reset_pin', true);
        }

        $user->vault_pin = Hash::make($request->vault_pin);
        $user->save();

        RateLimiter::clear($this->unlockRateKey($request, $user->id));
        $this->markVaultUnlocked($request, $user->id);

        return redirect()
            ->route('admin.personal_vault.index')
            ->with('success', 'Vault PIN has been reset and unlocked.');
    }

    public function showChangePin(Request $request)
    {
        return $this->renderShell($request, 'change_pin');
    }

    public function changePin(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_pin' => 'required|string',
            'vault_pin'   => 'required|string|min:4|max:20|confirmed',
        ], [
            'vault_pin.min'       => 'New Vault PIN must be at least 4 characters.',
            'vault_pin.confirmed' => 'New Vault PIN confirmation does not match.',
        ]);

        if (!Hash::check($request->current_pin, $user->vault_pin)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'errors' => ['current_pin' => ['Current Vault PIN is incorrect.']],
                ], 422);
            }
            return back()->withErrors(['current_pin' => 'Current Vault PIN is incorrect.']);
        }

        $user->vault_pin = Hash::make($request->vault_pin);
        $user->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Vault PIN updated successfully.',
            ]);
        }

        return redirect()
            ->route('admin.personal_vault.index')
            ->with('success', 'Vault PIN updated successfully.');
    }

    public function lock(Request $request)
    {
        $request->session()->forget(['personal_vault_unlocked_at', 'personal_vault_user_id']);

        return redirect()
            ->route('admin.personal_vault.unlock')
            ->with('info', 'Personal Vault has been locked.');
    }

    /**
     * Main Vault Ledger (returns JSON for smooth AJAX filtering, or full app shell on page load).
     */
    public function index(Request $request)
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json($this->buildLedgerPayload($request));
        }

        return $this->renderShell($request, 'ledger');
    }

    /**
     * Dedicated Add Entry URL (opens Create screen directly in app shell).
     */
    public function create(Request $request)
    {
        $defaultType = $request->query('type', 'expense');
        if (!array_key_exists($defaultType, PersonalVaultEntry::ENTRY_TYPES)) {
            $defaultType = 'expense';
        }

        return $this->renderShell($request, 'create', [
            'initialEntryType' => $defaultType,
        ]);
    }

    /**
     * Store a new Personal Vault entry.
     */
    public function store(Request $request)
    {
        $validated = $this->validateEntry($request);
        $userId = Auth::id();

        $validated['user_id'] = $userId;
        $validated['settled_amount'] = 0;

        if (!in_array($validated['entry_type'], PersonalVaultEntry::DUE_TYPES, true)) {
            $validated['due_date'] = null;
        }

        $validated['receipt_photo'] = $this->handlePrivateUpload($request, 'receipt_photo', $userId);

        $entry = PersonalVaultEntry::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'     => 'success',
                'message'    => 'Entry saved to Personal Vault.',
                'entry'      => $this->serializeEntry($entry),
                'categories' => $this->getSavedCategories(),
            ]);
        }

        return redirect()
            ->route('admin.personal_vault.index', ['tab' => $request->input('redirect_tab', 'all')])
            ->with('success', 'Entry saved to Personal Vault.');
    }

    /**
     * Dedicated Edit Entry URL (returns JSON for smooth screen open, or renders Edit screen directly).
     */
    public function edit(Request $request, $id)
    {
        $entry = PersonalVaultEntry::with('settlements')->findOrFail($id);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'entry'  => $this->serializeEntry($entry, true),
            ]);
        }

        return $this->renderShell($request, 'edit', [
            'initialEntry' => $this->serializeEntry($entry, true),
        ]);
    }

    /**
     * Update an existing Personal Vault entry.
     */
    public function update(Request $request, $id)
    {
        $userId = Auth::id();
        $entry = PersonalVaultEntry::findOrFail($id);

        $validated = $this->validateEntry($request);

        $isNewTypeDue = in_array($validated['entry_type'], PersonalVaultEntry::DUE_TYPES, true);
        if ($entry->isDue() && !$isNewTypeDue && $entry->settlements()->exists()) {
            $msg = 'Cannot change entry type to Expense/Income while due settlements exist. Remove settlements first.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->withErrors(['entry_type' => $msg])->withInput();
        }

        if ($isNewTypeDue && (float) $validated['amount'] < (float) $entry->settled_amount) {
            $msg = 'Amount cannot be less than already settled amount (' . number_format((float) $entry->settled_amount, 0) . ').';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->withErrors(['amount' => $msg])->withInput();
        }

        if (!$isNewTypeDue) {
            $validated['due_date'] = null;
            $validated['settled_amount'] = 0;
        }

        if ($request->boolean('remove_receipt')) {
            $this->deletePrivateFile($entry->receipt_photo);
            $validated['receipt_photo'] = null;
        } else {
            $validated['receipt_photo'] = $this->handlePrivateUpload(
                $request,
                'receipt_photo',
                $userId,
                $entry->receipt_photo
            );
        }

        $entry->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'     => 'success',
                'message'    => 'Entry updated successfully.',
                'entry'      => $this->serializeEntry($entry->fresh()),
                'categories' => $this->getSavedCategories(),
            ]);
        }

        return redirect()
            ->route('admin.personal_vault.index')
            ->with('success', 'Entry updated successfully.');
    }

    /**
     * Dedicated Settle Due URL (returns JSON for smooth screen open, or renders Settle screen directly).
     */
    public function showSettle(Request $request, $id)
    {
        $entry = PersonalVaultEntry::with('settlements')->findOrFail($id);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'entry'  => $this->serializeEntry($entry, true),
            ]);
        }

        if (!$entry->isDue()) {
            return redirect()->route('admin.personal_vault.edit', $entry->id);
        }

        return $this->renderShell($request, 'settle', [
            'initialEntry' => $this->serializeEntry($entry, true),
        ]);
    }

    /**
     * Record a partial or full settlement for a due entry.
     */
    public function settle(Request $request, $id)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'amount'          => 'required|numeric|min:0.01',
            'settlement_date' => 'required|date',
            'payment_method'  => 'nullable|string|max:60',
            'notes'           => 'nullable|string|max:1000',
            'receipt_photo'   => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $receiptPath = $this->handlePrivateUpload($request, 'receipt_photo', $userId);

        try {
            $result = DB::transaction(function () use ($id, $userId, $validated, $receiptPath) {
                $entry = PersonalVaultEntry::lockForUpdate()->findOrFail($id);

                if (!$entry->isDue()) {
                    return ['error' => 'Only Receivable or Payable dues can be settled.'];
                }

                $pending = $entry->pending_amount;
                if ($pending <= 0) {
                    return ['error' => 'This due is already fully settled.'];
                }

                $payAmount = round((float) $validated['amount'], 2);
                if ($payAmount > $pending + 0.001) {
                    return ['error' => 'Settlement amount cannot exceed remaining pending due (' . number_format($pending, 0) . ').'];
                }

                $applied = min($payAmount, $pending);

                PersonalVaultSettlement::create([
                    'entry_id'        => $entry->id,
                    'user_id'         => $userId,
                    'amount'          => $applied,
                    'settlement_date' => $validated['settlement_date'],
                    'payment_method'  => $validated['payment_method'] ?? null,
                    'receipt_photo'   => $receiptPath,
                    'notes'           => $validated['notes'] ?? null,
                ]);

                $entry->recalculateSettledAmount();

                return ['entry' => $entry->fresh('settlements')];
            });
        } catch (\Throwable $e) {
            if ($receiptPath) {
                $this->deletePrivateFile($receiptPath);
            }
            throw $e;
        }

        if (isset($result['error'])) {
            if ($receiptPath) {
                $this->deletePrivateFile($receiptPath);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $result['error']], 422);
            }

            return back()->withErrors(['amount' => $result['error']])->withInput();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Payment recorded successfully.',
                'entry'   => $this->serializeEntry($result['entry'], true),
            ]);
        }

        return redirect()
            ->route('admin.personal_vault.settle.form', $id)
            ->with('success', 'Payment recorded successfully.');
    }

    /**
     * Delete a single settlement record and recalculate parent due's settled amount.
     */
    public function destroySettlement(Request $request, $settlementId)
    {
        $updatedEntry = null;

        DB::transaction(function () use ($settlementId, &$updatedEntry) {
            $settlement = PersonalVaultSettlement::findOrFail($settlementId);
            $entry = PersonalVaultEntry::lockForUpdate()
                ->findOrFail($settlement->entry_id);

            $this->deletePrivateFile($settlement->receipt_photo);
            $settlement->delete();
            $entry->recalculateSettledAmount();
            $updatedEntry = $entry->fresh('settlements');
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Payment entry removed.',
                'entry'   => $this->serializeEntry($updatedEntry, true),
            ]);
        }

        return redirect()
            ->route('admin.personal_vault.settle.form', $updatedEntry->id)
            ->with('success', 'Payment entry removed.');
    }

    /**
     * Soft-delete a Personal Vault entry.
     */
    public function destroy(Request $request, $id)
    {
        $entry = PersonalVaultEntry::findOrFail($id);
        $entry->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Entry deleted from Personal Vault.',
            ]);
        }

        return redirect()
            ->route('admin.personal_vault.index')
            ->with('success', 'Entry deleted from Personal Vault.');
    }

    public function receipt($id)
    {
        $entry = PersonalVaultEntry::findOrFail($id);

        return $this->streamPrivateReceipt($entry->receipt_photo);
    }

    public function settlementReceipt($settlementId)
    {
        $settlement = PersonalVaultSettlement::findOrFail($settlementId);

        return $this->streamPrivateReceipt($settlement->receipt_photo);
    }

    /**
     * Render the unified smooth multi-screen Vault shell.
     */
    protected function renderShell(Request $request, string $screen = 'ledger', array $extra = [])
    {
        $payload = $this->buildLedgerPayload($request);

        return view('admin.personal_vault.index', array_merge([
            'initialScreen'     => $screen,
            'initialEntryType'  => $extra['initialEntryType'] ?? 'expense',
            'initialEntry'      => $extra['initialEntry'] ?? null,
            'initialPayload'    => $payload,
            'defaultCategories' => PersonalVaultEntry::DEFAULT_CATEGORIES,
            'paymentMethods'    => PersonalVaultEntry::PAYMENT_METHODS,
        ], $extra));
    }

    /**
     * Build filtered ledger entries, pagination info, and summary totals.
     */
    protected function buildLedgerPayload(Request $request): array
    {
        $activeTab = $request->query('tab', 'all');
        $allowedTabs = ['all', 'expense', 'income', 'receivable', 'payable', 'settled_dues'];
        if (!in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'all';
        }

        $period = $request->query('period', 'all');
        $allowedPeriods = ['all', 'today', 'week', 'month'];
        if (!in_array($period, $allowedPeriods, true)) {
            $period = 'all';
        }

        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        [$dateFrom, $dateTo] = $this->resolvePeriodDates($period);

        $query = PersonalVaultEntry::query();

        if ($activeTab === 'expense') {
            $query->where('entry_type', 'expense');
        } elseif ($activeTab === 'income') {
            $query->where('entry_type', 'income');
        } elseif ($activeTab === 'receivable') {
            $query->where('entry_type', 'receivable');
        } elseif ($activeTab === 'payable') {
            $query->where('entry_type', 'payable');
        } elseif ($activeTab === 'settled_dues') {
            $query->whereIn('entry_type', PersonalVaultEntry::DUE_TYPES)
                ->whereRaw('settled_amount >= amount');
        }

        if ($dateFrom && $dateTo) {
            $query->whereBetween('entry_date', [$dateFrom, $dateTo]);
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $this->applySearchFilter($query, $search);
        }

        $paginator = $query->withCount('settlements')
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $entries = collect($paginator->items())->map(fn (PersonalVaultEntry $e) => $this->serializeEntry($e))->values()->all();

        return [
            'entries'         => $entries,
            'activeTab'       => $activeTab,
            'period'          => $period,
            'search'          => $search,
            'category'        => $category,
            'summary'         => $this->computeSummary($dateFrom, $dateTo),
            'savedCategories' => $this->getSavedCategories(),
            'pagination'      => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem() ?? 0,
                'to'           => $paginator->lastItem() ?? 0,
            ],
        ];
    }

    protected function serializeEntry(PersonalVaultEntry $entry, bool $withSettlements = false): array
    {
        $isDue = $entry->isDue();
        $pending = $entry->pending_amount;
        $isOverdue = $isDue && $pending > 0 && $entry->due_date && $entry->due_date->isBefore(Carbon::today());

        $cleanPhone = $entry->person_phone ? preg_replace('/\D/', '', $entry->person_phone) : '';
        if ($cleanPhone && str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '92' . substr($cleanPhone, 1);
        }

        $data = [
            'id'                => $entry->id,
            'entry_type'        => $entry->entry_type,
            'entry_type_label'  => $entry->entry_type_label,
            'title'             => $entry->title,
            'category'          => $entry->category,
            'person_name'       => $entry->person_name,
            'person_phone'      => $entry->person_phone,
            'whatsapp_phone'    => $cleanPhone,
            'amount'            => (float) $entry->amount,
            'amount_formatted'  => number_format((float) $entry->amount, 0),
            'settled_amount'    => (float) $entry->settled_amount,
            'settled_formatted' => number_format((float) $entry->settled_amount, 0),
            'pending_amount'    => $pending,
            'pending_formatted' => number_format($pending, 0),
            'is_due'            => $isDue,
            'due_status'        => $entry->due_status,
            'entry_date'        => $entry->entry_date ? $entry->entry_date->format('Y-m-d') : null,
            'entry_date_fmt'    => $entry->entry_date ? $entry->entry_date->format('d M Y') : '—',
            'due_date'          => $entry->due_date ? $entry->due_date->format('Y-m-d') : null,
            'due_date_fmt'      => $entry->due_date ? $entry->due_date->format('d M Y') : null,
            'is_overdue'        => $isOverdue,
            'payment_method'    => $entry->payment_method,
            'notes'             => $entry->notes,
            'has_receipt'       => !empty($entry->receipt_photo),
            'receipt_url'       => $entry->receipt_photo ? route('admin.personal_vault.receipt', $entry->id) : null,
            'edit_url'          => route('admin.personal_vault.edit', $entry->id),
            'settle_url'        => route('admin.personal_vault.settle.form', $entry->id),
            'delete_url'        => route('admin.personal_vault.destroy', $entry->id),
        ];

        if ($withSettlements) {
            $data['settlements'] = $entry->settlements->map(function (PersonalVaultSettlement $s) {
                return [
                    'id'               => $s->id,
                    'amount'           => (float) $s->amount,
                    'amount_formatted' => number_format((float) $s->amount, 0),
                    'settlement_date'  => $s->settlement_date ? $s->settlement_date->format('d M Y') : '—',
                    'payment_method'   => $s->payment_method,
                    'notes'            => $s->notes,
                    'has_receipt'      => !empty($s->receipt_photo),
                    'receipt_url'      => $s->receipt_photo ? route('admin.personal_vault.settlement_receipt', $s->id) : null,
                    'delete_url'       => route('admin.personal_vault.settlements.destroy', $s->id),
                ];
            })->values()->all();
        }

        return $data;
    }

    protected function validateEntry(Request $request): array
    {
        $validated = $request->validate([
            'entry_type'     => 'required|in:expense,income,receivable,payable',
            'title'          => 'required|string|max:180',
            'category'       => 'nullable|string|max:80',
            'person_name'    => 'nullable|string|max:150',
            'person_phone'   => 'nullable|string|max:30',
            'amount'         => 'required|numeric|min:0.01|max:999999999.99',
            'entry_date'     => 'required|date',
            'due_date'       => 'nullable|date',
            'payment_method' => 'nullable|string|max:60',
            'notes'          => 'nullable|string|max:2000',
            'receipt_photo'  => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        unset($validated['receipt_photo']);

        return $validated;
    }

    protected function getSavedCategories(): array
    {
        return PersonalVaultEntry::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->toArray();
    }

    protected function resolvePeriodDates(string $period): array
    {
        $today = Carbon::today();

        if ($period === 'today') {
            $d = $today->toDateString();
            return [$d, $d];
        }

        if ($period === 'week') {
            return [
                $today->copy()->startOfWeek()->toDateString(),
                $today->copy()->endOfWeek()->toDateString(),
            ];
        }

        if ($period === 'month') {
            return [
                $today->copy()->startOfMonth()->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
            ];
        }

        return [null, null];
    }

    protected function computeSummary(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $base = PersonalVaultEntry::query();

        $periodBase = (clone $base);
        if ($dateFrom && $dateTo) {
            $periodBase->whereBetween('entry_date', [$dateFrom, $dateTo]);
        }

        $totalIncome = (float) (clone $periodBase)->where('entry_type', 'income')->sum('amount');
        $totalExpense = (float) (clone $periodBase)->where('entry_type', 'expense')->sum('amount');
        $netWallet = round($totalIncome - $totalExpense, 2);

        $monthStart = Carbon::now()->startOfMonth()->toDateString();
        $monthEnd = Carbon::now()->endOfMonth()->toDateString();
        $monthExpense = (float) (clone $base)
            ->where('entry_type', 'expense')
            ->whereBetween('entry_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $pendingReceivable = (float) (clone $base)
            ->where('entry_type', 'receivable')
            ->selectRaw('COALESCE(SUM(GREATEST(0, amount - settled_amount)), 0) as total')
            ->value('total');

        $pendingPayable = (float) (clone $base)
            ->where('entry_type', 'payable')
            ->selectRaw('COALESCE(SUM(GREATEST(0, amount - settled_amount)), 0) as total')
            ->value('total');

        $openReceivableCount = (clone $base)
            ->where('entry_type', 'receivable')
            ->whereRaw('settled_amount < amount')
            ->count();

        $openPayableCount = (clone $base)
            ->where('entry_type', 'payable')
            ->whereRaw('settled_amount < amount')
            ->count();

        $counts = [
            'all'          => (clone $base)->count(),
            'expense'      => (clone $base)->where('entry_type', 'expense')->count(),
            'income'       => (clone $base)->where('entry_type', 'income')->count(),
            'receivable'   => (clone $base)->where('entry_type', 'receivable')->count(),
            'payable'      => (clone $base)->where('entry_type', 'payable')->count(),
            'settled_dues' => (clone $base)->whereIn('entry_type', PersonalVaultEntry::DUE_TYPES)
                ->whereRaw('settled_amount >= amount')
                ->count(),
        ];

        return [
            'total_income'          => $totalIncome,
            'total_expense'         => $totalExpense,
            'net_wallet'            => $netWallet,
            'month_expense'         => $monthExpense,
            'pending_receivable'    => $pendingReceivable,
            'pending_payable'       => $pendingPayable,
            'net_dues'              => round($pendingReceivable - $pendingPayable, 2),
            'open_receivable_count' => $openReceivableCount,
            'open_payable_count'    => $openPayableCount,
            'is_date_filtered'      => (bool) ($dateFrom && $dateTo),
            'counts'                => $counts,
        ];
    }

    protected function applySearchFilter($query, string $search): void
    {
        $tokens = preg_split('/\s+/', trim($search)) ?: [];

        foreach ($tokens as $token) {
            if ($token === '') {
                continue;
            }

            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token);
            $like = "%{$escaped}%";
            $cleanNumeric = preg_replace('/[,\s]/', '', $token);

            $query->where(function ($q) use ($like, $cleanNumeric) {
                $q->where('title', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('person_name', 'like', $like)
                    ->orWhere('person_phone', 'like', $like)
                    ->orWhere('payment_method', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereRaw("DATE_FORMAT(entry_date, '%d %b %Y') LIKE ?", [$like])
                    ->orWhereRaw("DATE_FORMAT(due_date, '%d %b %Y') LIKE ?", [$like]);

                if ($cleanNumeric !== '' && is_numeric($cleanNumeric)) {
                    $numLike = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanNumeric) . '%';
                    $q->orWhereRaw('CAST(amount AS CHAR) LIKE ?', [$numLike])
                        ->orWhereRaw('CAST(settled_amount AS CHAR) LIKE ?', [$numLike]);
                }
            });
        }
    }

    protected function handlePrivateUpload(Request $request, string $field, int $userId, ?string $existingPath = null): ?string
    {
        if (!$request->hasFile($field)) {
            return $existingPath;
        }

        if ($existingPath) {
            $this->deletePrivateFile($existingPath);
        }

        $file = $request->file($field);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $fileName = 'vault_' . time() . '_' . Str::random(10) . '.' . $ext;
        $dir = "personal-vault/{$userId}";

        return $file->storeAs($dir, $fileName, 'local');
    }

    protected function deletePrivateFile(?string $path): void
    {
        if ($path && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    protected function streamPrivateReceipt(?string $path)
    {
        if (!$path || !Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $fullPath = Storage::disk('local')->path($path);
        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($fullPath) . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, private',
        ]);
    }

    protected function markVaultUnlocked(Request $request, int $userId): void
    {
        $request->session()->put('personal_vault_user_id', $userId);
        $request->session()->put('personal_vault_unlocked_at', now()->timestamp);
    }

    protected function unlockRateKey(Request $request, int $userId): string
    {
        return 'vault-unlock:' . $userId . '|' . $request->ip();
    }
}
