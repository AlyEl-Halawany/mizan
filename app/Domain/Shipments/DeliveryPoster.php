<?php

namespace App\Domain\Shipments;

use App\Domain\Ledger\LedgerService;
use App\Enums\LedgerDirection;
use App\Models\Shipment;

/**
 * Posts the money side of a delivered parcel: the cash the courier is holding,
 * the fee the platform earns and what is now owed to the merchant.
 */
class DeliveryPoster
{
    public function __construct(private readonly LedgerService $ledger) {}

    public function post(Shipment $shipment): void
    {
        if ($shipment->ledgerPosted()) {
            return;
        }

        $merchant = $shipment->merchant;
        $cod = $shipment->cod_amount_piastres;
        $fee = $shipment->total_fee_piastres;

        if ($cod > 0) {
            $this->ledger->post(
                postings: [
                    [
                        'account' => LedgerService::CASH,
                        'direction' => LedgerDirection::Debit,
                        'amount' => $cod,
                        'description' => "COD collected for {$shipment->reference}",
                    ],
                    [
                        'account' => $this->ledger->merchantPayable($merchant),
                        'direction' => LedgerDirection::Credit,
                        'amount' => $cod - $fee,
                        'description' => "Owed to merchant for {$shipment->reference}",
                    ],
                    [
                        'account' => LedgerService::FEE_REVENUE,
                        'direction' => LedgerDirection::Credit,
                        'amount' => $fee,
                        'description' => "Delivery fee for {$shipment->reference}",
                    ],
                ],
                merchantId: $merchant->id,
                shipmentId: $shipment->id,
            );

            return;
        }

        $this->ledger->post(
            postings: [
                [
                    'account' => $this->ledger->merchantReceivable($merchant),
                    'direction' => LedgerDirection::Debit,
                    'amount' => $fee,
                    'description' => "Fee billed for {$shipment->reference}",
                ],
                [
                    'account' => LedgerService::FEE_REVENUE,
                    'direction' => LedgerDirection::Credit,
                    'amount' => $fee,
                    'description' => "Delivery fee for {$shipment->reference}",
                ],
            ],
            merchantId: $merchant->id,
            shipmentId: $shipment->id,
        );
    }
}
