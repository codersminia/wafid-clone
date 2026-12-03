<?php

namespace App\Http\Controllers;

use App\Models\OfficeAgent;
use App\Models\OfficeCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfficeAgentController extends Controller
{
    /**
     * List all saved agents with their stored receivable, payable, and net balance.
     */
    public function index()
    {
        $agents = OfficeAgent::withCount('cases')
            ->orderBy('name')
            ->get();

        $totalReceivable = (float) $agents->sum('receivable_dues');
        $totalPayable = (float) $agents->sum('payable_dues');

        $summary = [
            'total_agents' => $agents->count(),
            'total_cases' => (int) $agents->sum('cases_count'),
            'total_receivable' => $totalReceivable,
            'total_payable' => $totalPayable,
            'net_dues' => (float) $agents->sum('net_balance'),
        ];

        return view('admin.office_agents.index', compact('agents', 'summary'));
    }

    /**
     * Store a new agent from the Office Agents management page.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
            'receivable_dues' => 'nullable|numeric|min:0',
            'payable_dues' => 'nullable|numeric|min:0',
        ]);

        $this->normalizeOpeningDues($validated);

        OfficeAgent::create($validated);

        return redirect()
            ->route('admin.office_agents.index')
            ->with('success', 'Agent added successfully.');
    }

    /**
     * Quick-create an agent via AJAX from the Create/Edit Office Case form.
     */
    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:150',
            'phone'           => 'nullable|string|max:30',
            'notes'           => 'nullable|string|max:1000',
            'receivable_dues' => 'nullable|numeric|min:0',
            'payable_dues'    => 'nullable|numeric|min:0',
        ]);

        $this->normalizeOpeningDues($validated);

        $agent = OfficeAgent::create($validated);

        return response()->json([
            'status' => 'success',
            'agent' => [
                'id'               => $agent->id,
                'name'             => $agent->name,
                'phone'            => $agent->phone,
                'running_net_dues' => (float) $agent->net_balance,
            ],
        ]);
    }

    /**
     * Net opposing opening balances when creating a new agent.
     */
    protected function normalizeOpeningDues(array &$validated): void
    {
        $receivable = (float) ($validated['receivable_dues'] ?? 0);
        $payable = (float) ($validated['payable_dues'] ?? 0);
        $offset = min($receivable, $payable);

        $validated['receivable_dues'] = round($receivable - $offset, 2);
        $validated['payable_dues'] = round($payable - $offset, 2);
        $validated['net_balance'] = round($validated['receivable_dues'] - $validated['payable_dues'], 2);
    }

    /**
     * Update an existing agent's info and sync assigned_to display name on linked cases.
     */
    public function update(Request $request, $id)
    {
        $agent = OfficeAgent::findOrFail($id);

        $validated = $request->validate([
            'name'  => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
        ]);

        $agent->update($validated);

        // Keep denormalized assigned_to text in sync for linked cases
        OfficeCase::where('agent_id', $agent->id)->update([
            'assigned_to' => $agent->name,
        ]);

        return redirect()
            ->route('admin.office_agents.index')
            ->with('success', 'Agent updated successfully.');
    }

    /**
     * Record cash received from or paid to an agent, updating receivable/payable and net balance.
     */
    public function adjustBalance(Request $request, $id)
    {
        $agent = OfficeAgent::findOrFail($id);

        $validated = $request->validate([
            'action_type' => 'required|in:received_from_agent,paid_to_agent',
            'amount'      => 'required|numeric|min:0.01',
        ]);

        $amount = (float) $validated['amount'];

        DB::transaction(function () use ($agent, $validated, $amount) {
            $receivable = (float) $agent->receivable_dues;
            $payable = (float) $agent->payable_dues;

            if ($validated['action_type'] === 'received_from_agent') {
                $deducted = min($receivable, $amount);
                $receivable -= $deducted;
                $payable += ($amount - $deducted);
                $settledType = 'receivable';
            } else {
                $deducted = min($payable, $amount);
                $payable -= $deducted;
                $receivable += ($amount - $deducted);
                $settledType = 'payable';
            }

            $agent->update([
                'receivable_dues' => $receivable,
                'payable_dues'    => $payable,
                'net_balance'     => $receivable - $payable,
            ]);

            if ($deducted > 0) {
                $agent->settlePendingCases($settledType, $deducted);
            }
        });

        return redirect()
            ->route('admin.office_agents.index')
            ->with('success', 'Agent balance updated successfully.');
    }

    /**
     * Soft delete an agent.
     */
    public function destroy($id)
    {
        $agent = OfficeAgent::findOrFail($id);
        $agent->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Agent deleted successfully.',
        ]);
    }
}
