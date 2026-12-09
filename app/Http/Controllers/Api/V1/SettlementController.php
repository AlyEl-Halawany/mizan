<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RemittanceResource;
use App\Models\Merchant;
use App\Models\Remittance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SettlementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');

        $settlements = Remittance::query()
            ->with(['carrier', 'lines'])
            ->where('merchant_id', $merchant->id)
            ->orderByDesc('statement_date')
            ->orderByDesc('id')
            ->paginate((int) $request->integer('per_page', 25));

        return RemittanceResource::collection($settlements);
    }

    public function show(Request $request, string $reference): RemittanceResource
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');

        $settlement = Remittance::query()
            ->with(['carrier', 'lines'])
            ->where('merchant_id', $merchant->id)
            ->where('reference', $reference)
            ->firstOrFail();

        return new RemittanceResource($settlement);
    }
}
