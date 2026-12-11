<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo data for local use. Login: demo@baytna.test / password */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(['email' => 'demo@baytna.test'], ['name' => 'Demo Landlord', 'password' => 'password']);
        $account = Account::firstOrCreate(['slug' => 'demo-properties'], ['name' => 'Demo Properties LLC']);
        $account->users()->syncWithoutDetaching($user);

        if ($account->properties()->exists()) {
            return;
        }

        $owner = $account->owners()->create(['name' => 'Khalid Al Mansoori', 'phone' => '+971501112233', 'commission_percent' => 5]);

        $tower = $account->properties()->create(['name' => 'Marina Pearl Tower', 'type' => 'apartment_building', 'community' => 'Dubai Marina', 'owner_id' => $owner->id]);
        $villa = $account->properties()->create(['name' => 'Al Barsha Shared Villa', 'type' => 'shared_accommodation', 'community' => 'Al Barsha']);
        $shop = $account->properties()->create(['name' => 'Karama Retail Unit', 'type' => 'shop', 'community' => 'Al Karama', 'owner_id' => $owner->id]);

        $u1204 = $account->units()->create(['property_id' => $tower->id, 'kind' => 'unit', 'code' => '1204', 'name' => '1BR 1204', 'annual_rent' => 95000]);
        $account->units()->create(['property_id' => $tower->id, 'kind' => 'unit', 'code' => '1507', 'name' => '2BR 1507', 'annual_rent' => 140000]);
        $room = $account->units()->create(['property_id' => $villa->id, 'kind' => 'room', 'code' => 'R1', 'name' => 'Room 1', 'annual_rent' => 0, 'capacity' => 3]);
        $beds = collect(['A', 'B', 'C'])->map(fn ($b) => $account->units()->create([
            'property_id' => $villa->id, 'parent_id' => $room->id, 'kind' => 'bed', 'code' => "R1-$b", 'name' => "Bed $b", 'annual_rent' => 9600,
        ]));
        $shopUnit = $account->units()->create(['property_id' => $shop->id, 'kind' => 'unit', 'code' => 'S-03', 'annual_rent' => 180000]);

        $t = fn ($name, $nat) => $account->tenants()->create(['name' => $name, 'phone' => '+97150'.random_int(1000000, 9999999), 'nationality' => $nat]);

        $leases = [
            [$u1204, $t('Priya Nair', 'Indian'), now()->subMonths(10)->startOfMonth(), 95000, 4, false, 'EJ-2026-118842'],
            [$beds[0], $t('Joel Santos', 'Filipino'), now()->subMonths(2), 9600, 12, false, null],
            [$beds[1], $t('Ahmed Raza', 'Pakistani'), now()->subMonth(), 9600, 12, false, null],
            [$shopUnit, $t('Noor Trading LLC', 'Emirati'), now()->subMonths(3), 180000, 4, true, 'EJ-2026-204511'],
        ];

        foreach ($leases as [$unit, $tenant, $start, $rent, $cheques, $vat, $ejari]) {
            $lease = $account->leases()->create([
                'unit_id' => $unit->id, 'tenant_id' => $tenant->id,
                'start_date' => $start, 'end_date' => $start->copy()->addYear()->subDay(),
                'annual_rent' => $rent, 'cheque_count' => $cheques, 'vat_applicable' => $vat,
                'security_deposit' => round($rent * 0.05), 'ejari_number' => $ejari, 'status' => 'active',
            ]);

            foreach ($lease->payments as $p) {
                $p->update(['cheque_number' => (string) random_int(100000, 999999), 'bank' => 'Emirates NBD']);
                if ($p->due_date->isBefore(now()->subDays(5))) {
                    $p->markCleared($p->due_date->toDateString());
                }
            }
        }

        // One bounced cheque to show the follow-up flow.
        $account->rentPayments()->where('status', 'pending')->orderBy('due_date')->first()?->markBounced('Insufficient funds');

        // Tenant portal demo login: joel@baytna.test / password (has the bounced cheque).
        $account->tenants()->where('name', 'Joel Santos')->first()?->forceFill([
            'email' => 'joel@baytna.test', 'password' => 'password', 'portal_activated_at' => now(),
        ])->save();

        $account->expenses()->create(['property_id' => $tower->id, 'date' => now(), 'category' => 'service_charge', 'amount' => 4200, 'description' => 'Q4 service charge']);
        $account->maintenanceRequests()->create(['unit_id' => $u1204->id, 'title' => 'AC not cooling', 'category' => 'ac', 'priority' => 'high']);
    }
}
