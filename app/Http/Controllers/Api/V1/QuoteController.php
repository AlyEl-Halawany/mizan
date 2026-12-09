<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Pricing\PricingService;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuoteRequest;
use App\Models\Merchant;
use App\Models\Zone;
use App\Support\Money;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    public function __invoke(QuoteRequest $request, PricingService $pricing): JsonResponse
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');

        $zone = Zone::query()->where('code', (string) $request->input('zone_code'))->firstOrFail();

        $quote = $pricing->quote(
            merchant: $merchant,
            zone: $zone,
            weightGrams: $request->integer('weight_g'),
            codPiastres: $request->filled('cod_amount') ? Money::parse((string) $request->input('cod_amount')) : 0,
            declaredValuePiastres: $request->filled('declared_value') ? Money::parse((string) $request->input('declared_value')) : 0,
            insured: $request->boolean('insured'),
        );

        return response()->json([
            'data' => [
                'zone_code' => $zone->code,
                'currency' => 'EGP',
                'billable_kg' => $quote->billableKg,
                'base_fee' => Money::toDecimal($quote->baseFeePiastres),
                'weight_fee' => Money::toDecimal($quote->weightFeePiastres),
                'cod_fee' => Money::toDecimal($quote->codFeePiastres),
                'insurance_fee' => Money::toDecimal($quote->insuranceFeePiastres),
                'total' => Money::toDecimal($quote->totalPiastres),
                'tariff' => $quote->tariff->name,
            ],
        ]);
    }
}
