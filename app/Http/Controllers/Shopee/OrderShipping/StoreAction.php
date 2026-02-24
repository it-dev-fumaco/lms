<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\OrderShipping;

use App\Events\Shopee\OrderShipped;
use App\Models\OrderStatusChange;
use App\Services\ERPService;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders;
use Illuminate\Support\Facades\Http;

class StoreAction
{
    public function __construct(private ERPService $erp) {}

    public function __invoke(string $id)
    {
        info('POST /shopee/orders/{order}/ship', ['order' => $id]);

        $addressId = request('address_id');
        $pickupTimeId = request('pickup_time_id');

        $salesOrder = $this->erp->getSalesOrderByPONumber($id);

        try {
            $accessToken = Tokens::accessToken();
            $timestamp = time();

            $partnerId = config('shopee.partner_id');
            $shopId = config('shopee.shop_id');
            $partnerKey = config('shopee.partner_key');

            $endpoint = '/api/v2/logistics/ship_order';
            $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
            $sign = hash_hmac('sha256', $base, $partnerKey);

            $body = [
                'order_sn' => $id,
                'package_number' => '',
                'pickup' => [
                    'address_id' => (int) $addressId,
                    'pickup_time_id' => (string) $pickupTimeId,
                    'tracking_number' => '',
                ],
            ];

            $path = $endpoint.'?'.http_build_query([
                'partner_id' => $partnerId,
                'timestamp' => $timestamp,
                'sign' => $sign,
                'shop_id' => $shopId,
                'access_token' => $accessToken,
            ]);

            $response = Http::throw()
                ->baseUrl(config('shopee.base_url'))
                ->post($path, $body)
                ->json();

            $salesOrder = $this->erp->getSalesOrderByPONumber($id);

            if ($salesOrder) {
                $deliveryNote = $salesOrder->delivery_note;

                if ($deliveryNote) {
                    $this->erp->erpSubmitDeliveryNote($deliveryNote->name);
                }

                $this->erp->erpCreateSalesInvoice($salesOrder->name, 'shopee');
            }

            OrderStatusChange::create([
                'provider' => 'shopee',
                'order_number' => $id,
                'status' => 'shipped',
            ]);

            OrderShipped::dispatch($id);

            Orders::clearCountCache();

            return redirect()->back()->with('success', 'Order shipped successfully');
        } catch (\Throwable $th) {
            throw $th;

            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
