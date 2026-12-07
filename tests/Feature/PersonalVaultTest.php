<?php

namespace Tests\Feature;

use App\Models\PersonalVaultEntry;
use App\Models\PersonalVaultSettlement;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonalVaultTest extends TestCase
{
    use DatabaseTransactions;

    protected function createAdminUser(bool $isOwner = false, ?string $vaultPin = null): User
    {
        $user = User::create([
            'name'     => $isOwner ? 'Test Owner' : 'Test Staff Admin',
            'email'    => ($isOwner ? 'owner_' : 'staff_') . uniqid() . '@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $user->is_admin = true;
        $user->is_owner = $isOwner;
        if ($vaultPin !== null) {
            $user->vault_pin = Hash::make($vaultPin);
        }
        $user->save();

        return $user;
    }

    public function test_non_owner_admin_cannot_access_personal_vault(): void
    {
        $staffAdmin = $this->createAdminUser(false, null);

        $this->actingAs($staffAdmin)
            ->get(route('admin.personal_vault.index'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($staffAdmin)
            ->getJson(route('admin.personal_vault.index'))
            ->assertStatus(403);
    }

    public function test_owner_without_pin_is_redirected_to_setup_and_can_create_pin(): void
    {
        $owner = $this->createAdminUser(true, null);

        $this->actingAs($owner)
            ->get(route('admin.personal_vault.index'))
            ->assertRedirect(route('admin.personal_vault.setup_pin'));

        $this->actingAs($owner)
            ->post(route('admin.personal_vault.setup_pin.store'), [
                'account_password'       => 'wrong-pass',
                'vault_pin'              => '1234',
                'vault_pin_confirmation' => '1234',
            ])
            ->assertSessionHasErrors('account_password');

        $this->actingAs($owner)
            ->post(route('admin.personal_vault.setup_pin.store'), [
                'account_password'       => 'secret123',
                'vault_pin'              => '4829',
                'vault_pin_confirmation' => '4829',
            ])
            ->assertRedirect(route('admin.personal_vault.index'));

        $owner->refresh();
        $this->assertTrue(Hash::check('4829', $owner->vault_pin));

        $this->actingAs($owner)
            ->get(route('admin.personal_vault.index'))
            ->assertStatus(200)
            ->assertSee('Personal Vault');
    }

    public function test_locked_vault_blocks_access_and_pin_unlock_works(): void
    {
        $owner = $this->createAdminUser(true, '9988');

        $this->actingAs($owner)
            ->get(route('admin.personal_vault.index'))
            ->assertRedirect(route('admin.personal_vault.unlock'));

        $this->actingAs($owner)
            ->getJson(route('admin.personal_vault.index'))
            ->assertStatus(423);

        $this->actingAs($owner)
            ->post(route('admin.personal_vault.unlock.submit'), ['vault_pin' => '0000'])
            ->assertSessionHasErrors('vault_pin');

        $this->actingAs($owner)
            ->post(route('admin.personal_vault.unlock.submit'), ['vault_pin' => '9988'])
            ->assertRedirect(route('admin.personal_vault.index'));

        $this->actingAs($owner)
            ->post(route('admin.personal_vault.lock'))
            ->assertRedirect(route('admin.personal_vault.unlock'));

        $this->actingAs($owner)
            ->getJson(route('admin.personal_vault.index'))
            ->assertStatus(423);
    }

    public function test_smooth_ajax_and_direct_page_flows_work_end_to_end(): void
    {
        Storage::fake('local');

        $owner = $this->createAdminUser(true, '2468');
        $otherOwner = $this->createAdminUser(true, '1357');

        $this->actingAs($owner)
            ->post(route('admin.personal_vault.unlock.submit'), ['vault_pin' => '2468'])
            ->assertRedirect(route('admin.personal_vault.index'));

        $baselineResp = $this->actingAs($owner)
            ->getJson(route('admin.personal_vault.index'))
            ->assertStatus(200)
            ->json();
        $baselineNetWallet = (float) $baselineResp['summary']['net_wallet'];
        $baselinePendingReceivable = (float) $baselineResp['summary']['pending_receivable'];

        // Direct create URL renders app shell onto create screen
        $this->actingAs($owner)
            ->get(route('admin.personal_vault.create', ['type' => 'expense']))
            ->assertStatus(200)
            ->assertSee('New Vault Entry');

        // 1. Store Income via AJAX (no page refresh)
        $this->actingAs($owner)
            ->postJson(route('admin.personal_vault.store'), [
                'entry_type'     => 'income',
                'title'          => 'Monthly Profit Draw',
                'category'       => 'Business Profit',
                'amount'         => 100000,
                'entry_date'     => '2026-12-01',
                'payment_method' => 'Bank Transfer',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        // 2. Store Expense with Private Receipt via AJAX
        $receipt = UploadedFile::fake()->image('bill.jpg');
        $expenseResp = $this->actingAs($owner)
            ->postJson(route('admin.personal_vault.store'), [
                'entry_type'     => 'expense',
                'title'          => 'Home Electricity Bill VaultTest',
                'category'       => 'Bills & Utilities',
                'amount'         => 15000,
                'entry_date'     => '2026-12-02',
                'payment_method' => 'Cash',
                'receipt_photo'  => $receipt,
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success'])
            ->json();

        $expenseEntry = PersonalVaultEntry::findOrFail($expenseResp['entry']['id']);

        Storage::disk('local')->assertExists($expenseEntry->receipt_photo);

        $this->actingAs($owner)
            ->get(route('admin.personal_vault.receipt', $expenseEntry->id))
            ->assertStatus(200);

        // Fetch entry JSON for edit screen + direct edit URL
        $this->actingAs($owner)
            ->getJson(route('admin.personal_vault.edit', $expenseEntry->id))
            ->assertStatus(200)
            ->assertJsonPath('entry.title', 'Home Electricity Bill VaultTest');

        $this->actingAs($owner)
            ->get(route('admin.personal_vault.edit', $expenseEntry->id))
            ->assertStatus(200)
            ->assertSee('vaultScreenForm');

        // Update via AJAX
        $this->actingAs($owner)
            ->postJson(route('admin.personal_vault.update', $expenseEntry->id), [
                'entry_type' => 'expense',
                'title'      => 'Home Electricity Bill Updated VaultTest',
                'amount'     => 16000,
                'entry_date' => '2026-12-02',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        // 3. Store Receivable Due & Settle via AJAX
        $dueResp = $this->actingAs($owner)
            ->postJson(route('admin.personal_vault.store'), [
                'entry_type'   => 'receivable',
                'title'        => 'Personal Loan to Bilal VaultTest',
                'category'     => 'Personal Loan Given',
                'person_name'  => 'Bilal Ahmed',
                'person_phone' => '03001234567',
                'amount'       => 50000,
                'entry_date'   => '2026-12-03',
                'due_date'     => '2026-12-20',
            ])
            ->assertStatus(200)
            ->json();

        $dueEntry = PersonalVaultEntry::findOrFail($dueResp['entry']['id']);

        $this->actingAs($owner)
            ->getJson(route('admin.personal_vault.settle.form', $dueEntry->id))
            ->assertStatus(200)
            ->assertJsonPath('entry.pending_amount', 50000);

        $this->actingAs($owner)
            ->postJson(route('admin.personal_vault.settle', $dueEntry->id), [
                'amount'          => 20000,
                'settlement_date' => '2026-12-05',
                'payment_method'  => 'Cash',
                'notes'           => 'First installment',
            ])
            ->assertStatus(200)
            ->assertJsonPath('entry.pending_amount', 30000);

        // Live AJAX filtering & search
        $ledgerResp = $this->actingAs($owner)
            ->getJson(route('admin.personal_vault.index', ['tab' => 'expense', 'q' => 'VaultTest']))
            ->assertStatus(200)
            ->json();

        $this->assertCount(1, $ledgerResp['entries']);
        $this->assertEquals('Home Electricity Bill Updated VaultTest', $ledgerResp['entries'][0]['title']);
        $this->assertEquals($baselineNetWallet + 84000.0, (float) $ledgerResp['summary']['net_wallet']);
        $this->assertEquals($baselinePendingReceivable + 30000.0, (float) $ledgerResp['summary']['pending_receivable']);

        // Change PIN via AJAX while $owner session is unlocked
        $this->actingAs($owner)
            ->postJson(route('admin.personal_vault.change_pin'), [
                'current_pin'            => '2468',
                'vault_pin'              => '5566',
                'vault_pin_confirmation' => '5566',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $owner->refresh();
        $this->assertTrue(Hash::check('5566', $owner->vault_pin));

        // Second owner shares the exact same vault after unlocking with their own PIN
        $this->actingAs($otherOwner)
            ->post(route('admin.personal_vault.unlock.submit'), ['vault_pin' => '1357'])
            ->assertRedirect(route('admin.personal_vault.index'));

        $otherLedgerResp = $this->actingAs($otherOwner)
            ->getJson(route('admin.personal_vault.index', ['tab' => 'expense', 'q' => 'VaultTest']))
            ->assertStatus(200)
            ->json();

        $this->assertCount(1, $otherLedgerResp['entries']);
        $this->assertEquals('Home Electricity Bill Updated VaultTest', $otherLedgerResp['entries'][0]['title']);

        $this->actingAs($otherOwner)
            ->getJson(route('admin.personal_vault.edit', $dueEntry->id))
            ->assertStatus(200)
            ->assertJsonPath('entry.id', $dueEntry->id);

        $this->actingAs($otherOwner)
            ->get(route('admin.personal_vault.receipt', $expenseEntry->id))
            ->assertStatus(200);

        // Second owner can delete settlement on the shared vault via AJAX
        $settlement = PersonalVaultSettlement::where('entry_id', $dueEntry->id)->firstOrFail();
        $this->actingAs($otherOwner)
            ->deleteJson(route('admin.personal_vault.settlements.destroy', $settlement->id))
            ->assertStatus(200)
            ->assertJsonPath('entry.pending_amount', 50000);
    }
}
