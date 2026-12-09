<?php

namespace Database\Seeders;

use App\Domain\Carriers\CarrierGateway;
use App\Domain\Shipments\ShipmentCreator;
use App\Domain\Shipments\ShipmentStateMachine;
use App\Enums\ActorType;
use App\Enums\ApiScope;
use App\Enums\Role;
use App\Enums\ShipmentStatus;
use App\Models\ApiKey;
use App\Models\Carrier;
use App\Models\Driver;
use App\Models\Merchant;
use App\Models\Shipment;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoSeeder extends Seeder
{
    private ShipmentStateMachine $machine;

    public function run(): void
    {
        $this->machine = app(ShipmentStateMachine::class);

        $zones = $this->zones();
        $carriers = $this->carriers();
        $merchants = $this->merchants($zones, $carriers);

        $this->call(DemoRemittanceSeeder::class);
    }

    /** @return array<string, Zone> */
    private function zones(): array
    {
        $rows = [
            ['CAI-NASR', 'Cairo - Nasr City', 'القاهرة - مدينة نصر', 'Cairo', 'Nasr City', false],
            ['CAI-MAADI', 'Cairo - Maadi', 'القاهرة - المعادي', 'Cairo', 'Maadi', false],
            ['GIZ-DOKKI', 'Giza - Dokki', 'الجيزة - الدقي', 'Giza', 'Dokki', false],
            ['ALX-SMOUHA', 'Alexandria - Smouha', 'الإسكندرية - سموحة', 'Alexandria', 'Smouha', false],
            ['ALX-MONTZAH', 'Alexandria - Montzah', 'الإسكندرية - المنتزه', 'Alexandria', 'Montzah', false],
            ['MNS-CITY', 'Mansoura', 'المنصورة', 'Dakahlia', 'Mansoura', false],
            ['ASW-CITY', 'Aswan', 'أسوان', 'Aswan', 'Aswan', true],
        ];

        $zones = [];

        foreach ($rows as [$code, $en, $ar, $governorate, $city, $remote]) {
            $zones[$code] = Zone::updateOrCreate(
                ['code' => $code],
                ['name_en' => $en, 'name_ar' => $ar, 'governorate' => $governorate, 'city' => $city, 'remote' => $remote],
            );
        }

        return $zones;
    }

    /** @return array<string, Carrier> */
    private function carriers(): array
    {
        return [
            'NILE' => Carrier::updateOrCreate(
                ['code' => 'NILE'],
                ['name' => 'Nile Express', 'api_base_url' => 'https://api.nile-express.test', 'webhook_secret' => 'nile-demo-secret', 'active' => true],
            ),
            'DELTA' => Carrier::updateOrCreate(
                ['code' => 'DELTA'],
                ['name' => 'Delta Logistics', 'api_base_url' => 'https://api.delta-logistics.test', 'webhook_secret' => 'delta-demo-secret', 'active' => true],
            ),
        ];
    }

    /**
     * @param  array<string, Zone>  $zones
     * @param  array<string, Carrier>  $carriers
     * @return array<string, Merchant>
     */
    private function merchants(array $zones, array $carriers): array
    {
        $zahra = Merchant::updateOrCreate(
            ['slug' => 'zahra-home'],
            ['name' => 'Zahra Home', 'status' => 'active', 'currency' => 'EGP', 'contact_phone' => '+201001234567', 'contact_email' => 'ops@zahrahome.test'],
        );

        $kayan = Merchant::updateOrCreate(
            ['slug' => 'kayan-sport'],
            ['name' => 'Kayan Sport', 'status' => 'active', 'currency' => 'EGP', 'contact_phone' => '+201112223344', 'contact_email' => 'ops@kayansport.test'],
        );

        $this->tariffs($zahra, $zones, 4500);
        $this->tariffs($kayan, $zones, 5200);

        $this->staff($zahra);
        $this->staff($kayan);

        foreach ($carriers as $carrier) {
            foreach (['Ahmed Sobhy', 'Kareem Fathy', 'Mostafa Gamal'] as $name) {
                Driver::updateOrCreate(
                    ['carrier_id' => $carrier->id, 'name' => $name],
                    ['phone' => '+2012'.fake()->unique()->numerify('#######'), 'capacity' => 35, 'active' => true],
                );
            }
        }

        ApiKey::updateOrCreate(
            ['prefix' => 'mz_demo0001'],
            [
                'merchant_id' => $zahra->id,
                'name' => 'Demo integration key',
                'hash' => hash('sha256', 'mz_demo0001.demo-plaintext-key'),
                'scopes' => ApiScope::values(),
            ],
        );

        $this->shipments($zahra, $carriers, $zones, 60, 14);
        $this->shipments($kayan, $carriers, $zones, 26, 12);

        return ['zahra' => $zahra, 'kayan' => $kayan];
    }

    /**
     * @param  array<string, Zone>  $zones
     */
    private function tariffs(Merchant $merchant, array $zones, int $baseFee): void
    {
        foreach ($zones as $zone) {
            Tariff::updateOrCreate(
                ['merchant_id' => $merchant->id, 'zone_id' => $zone->id, 'name' => 'Standard'],
                [
                    'base_fee_piastres' => $zone->remote ? $baseFee + 2500 : $baseFee,
                    'per_kg_piastres' => 1200,
                    'cod_fee_bps' => 150,
                    'insurance_fee_bps' => 100,
                    'min_weight_g' => 0,
                    'max_weight_g' => 10000,
                    'weight_slab_g' => 1000,
                    'active' => true,
                    'effective_from' => now()->subYear()->toDateString(),
                ],
            );
        }

        Tariff::updateOrCreate(
            ['merchant_id' => $merchant->id, 'zone_id' => null, 'name' => 'Heavy parcels'],
            [
                'base_fee_piastres' => $baseFee + 3000,
                'per_kg_piastres' => 950,
                'cod_fee_bps' => 100,
                'insurance_fee_bps' => 100,
                'min_weight_g' => 10000,
                'max_weight_g' => null,
                'weight_slab_g' => 1000,
                'active' => true,
                'effective_from' => now()->subYear()->toDateString(),
            ],
        );
    }

    private function staff(Merchant $merchant): void
    {
        $people = $merchant->slug === 'zahra-home'
            ? [
                ['Hoda Kamel', 'hoda@zahrahome.test', Role::Owner],
                ['Mahmoud Adel', 'mahmoud@zahrahome.test', Role::Ops],
                ['Nour Sherif', 'nour@zahrahome.test', Role::Finance],
                ['Sara Fathy', 'sara@zahrahome.test', Role::Viewer],
            ]
            : [
                ['Tarek Younis', 'tarek@kayansport.test', Role::Owner],
                ['Dina Wagih', 'dina@kayansport.test', Role::Ops],
            ];

        foreach ($people as [$name, $email, $role]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'merchant_id' => $merchant->id,
                    'name' => $name,
                    'password' => 'password',
                    'role' => $role->value,
                    'status' => 'active',
                ],
            );
        }
    }

    /**
     * @param  array<string, Carrier>  $carriers
     * @param  array<string, Zone>  $zones
     */
    private function shipments(Merchant $merchant, array $carriers, array $zones, int $count, int $daysBack): void
    {
        $creator = app(ShipmentCreator::class);
        $gateway = app(CarrierGateway::class);

        $people = [
            ['Mona Abdelrahman', '01012345678'],
            ['Youssef El Sayed', '01123456789'],
            ['Salma Hosny', '01234567890'],
            ['Karim Nabil', '01098765432'],
            ['Rania Mostafa', '01187654321'],
            ['Ahmed Shoukry', '01276543210'],
            ['Dalia Farouk', '01011223344'],
            ['Omar Zakaria', '01155667788'],
            ['Nada Ibrahim', '01299887766'],
            ['Hassan Abou Zeid', '01066778899'],
        ];

        $streets = ['12 El Hegaz Street', '5 Abbas El Akkad', '23 Makram Ebeid', '9 Gamet El Dowal',
            '31 El Merghany', '7 Ahmed Orabi', '18 Syria Street', '44 Port Said Street'];

        $outcomes = [
            'delivered', 'delivered', 'delivered', 'delivered', 'delivered', 'delivered',
            'failed', 'in_transit', 'in_transit', 'out_for_delivery', 'pickup_scheduled',
            'returned', 'created', 'cancelled',
        ];

        for ($i = 0; $i < $count; $i++) {
            $zone = $zones[array_rand($zones)];
            $carrier = $carriers[array_rand($carriers)];
            [$name, $phone] = $people[array_rand($people)];
            $cod = random_int(0, 3) === 0 ? 0 : random_int(4, 45) * 10000;

            $shipment = $creator->create(
                merchant: $merchant,
                carrier: $carrier,
                zone: $zone,
                data: [
                    'recipient_name' => $name,
                    'recipient_phone' => $phone,
                    'address_line' => $streets[array_rand($streets)],
                    'city' => $zone->city,
                    'governorate' => $zone->governorate,
                    'weight_g' => random_int(400, 14000),
                    'cod_amount_piastres' => $cod,
                    'declared_value_piastres' => $cod,
                    'insured' => random_int(1, 6) === 1,
                    'scheduled_pickup_date' => now()->addDay()->toDateString(),
                ],
                actorType: ActorType::System,
            );

            $booking = $gateway->book($shipment);
            $shipment->update(['carrier_tracking_number' => $booking->trackingNumber]);

            $this->walk($shipment, $outcomes[array_rand($outcomes)]);

            $createdAt = now()
                ->subDays(random_int(0, $daysBack))
                ->setTime(random_int(9, 20), random_int(0, 59));

            $this->backdate($shipment->fresh(), $createdAt);
        }
    }

    /**
     * Push the shipment and its timeline back in time so the demo reads like a
     * book of record rather than a fixture written in one second.
     */
    private function backdate(Shipment $shipment, Carbon $createdAt): void
    {
        $cursor = $createdAt->copy();

        foreach ($shipment->events()->orderBy('id')->get() as $event) {
            $occurredAt = $cursor->greaterThan(now()) ? now()->subMinutes(5) : $cursor->copy();

            $event->forceFill(['occurred_at' => $occurredAt])->save();

            if ($event->to_status === ShipmentStatus::PickedUp) {
                $shipment->picked_up_at = $occurredAt;
            }

            if ($event->to_status === ShipmentStatus::Delivered) {
                $shipment->delivered_at = $occurredAt;
            }

            $cursor->addHours(random_int(2, 11));
        }

        $shipment->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
    }

    private function walk(Shipment $shipment, string $outcome): void
    {
        $paths = [
            'created' => [],
            'pickup_scheduled' => [ShipmentStatus::PickupScheduled],
            'in_transit' => [ShipmentStatus::PickupScheduled, ShipmentStatus::PickedUp, ShipmentStatus::InTransit],
            'out_for_delivery' => [ShipmentStatus::PickupScheduled, ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery],
            'delivered' => [ShipmentStatus::PickupScheduled, ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery, ShipmentStatus::Delivered],
            'failed' => [ShipmentStatus::PickupScheduled, ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery, ShipmentStatus::Failed],
            'returned' => [
                ShipmentStatus::PickupScheduled, ShipmentStatus::PickedUp, ShipmentStatus::InTransit,
                ShipmentStatus::OutForDelivery, ShipmentStatus::Failed,
                ShipmentStatus::OutForDelivery, ShipmentStatus::Failed,
                ShipmentStatus::OutForDelivery, ShipmentStatus::Failed,
                ShipmentStatus::Returned,
            ],
            'cancelled' => [ShipmentStatus::Cancelled],
        ];

        foreach ($paths[$outcome] ?? [] as $status) {
            $shipment = $this->machine->transition(
                shipment: $shipment,
                to: $status,
                actorType: ActorType::System,
                actorId: 'demo-seeder',
                reason: $status === ShipmentStatus::Failed ? 'recipient_unreachable' : null,
            );
        }
    }
}
