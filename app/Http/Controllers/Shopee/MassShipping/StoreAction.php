<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shopee\MassShipping;

use App\Events\Shopee\OrderShipped;
use App\Http\Integrations\Shopee\Requests\MassShipOrder;
use App\Http\Integrations\Shopee\ShopeeConnector;
use App\Models\OrderStatusChange;
use App\Services\ERPService;
use App\Shopee\Facades\Tokens;
use App\Shopee\Orders as ShopeeOrders;
use Illuminate\Http\Request;

class StoreAction
{
    public function __construct(private ERPService $erp) {}

    public function __invoke(Request $request)
    {
        $packageList = $request->input('package_list', []);
        $pickup = $request->input('pickup');
        $dropoff = $request->input('dropoff');
        $orderSns = $request->input('order_sns', []);

        if (empty($packageList)) {
            return response()->json(['error' => 'No packages provided'], 422);
        }

        info('POST /shopee/mass-ship', [
            'order_sns' => $orderSns,
            'package_count' => count($packageList),
        ]);

        $shopee = new ShopeeConnector;

        // Ship orders in chunks of 50 (API limit)
        $allSuccess = [];
        $allFail = [];

        foreach (array_chunk($packageList, 50) as $chunk) {
            $response = $shopee->send(
                new MassShipOrder(
                    Tokens::accessToken(),
                    $chunk,
                    $pickup,
                    $dropoff,
                )
            );

            $data = $response->json();

            if (! empty($data['error'])) {
                return response()->json([
                    'error' => $data['message'] ?? $data['error'],
                    'success_list' => $allSuccess,
                    'fail_list' => $allFail,
                ], 422);
            }

            $successList = $data['response']['success_list'] ?? [];
            $failList = $data['response']['fail_list'] ?? [];

            $allSuccess = array_merge($allSuccess, $successList);
            $allFail = array_merge($allFail, $failList);
        }

        // Build a map of package_number -> order_sn from the provided order data
        $orders = (new ShopeeOrders)->findByIds($orderSns);
        $packageToOrder = [];
        foreach ($orders as $order) {
            foreach ($order['package_list'] ?? [] as $package) {
                $packageToOrder[$package['package_number']] = $order['order_sn'];
            }
        }

        // Process ERP updates for successfully shipped orders
        $shippedOrderSns = collect($allSuccess)
            ->map(fn ($item) => $packageToOrder[$item['package_number']] ?? null)
            ->filter()
            ->unique()
            ->values();

        foreach ($shippedOrderSns as $orderSn) {
            try {
                $salesOrder = $this->erp->getSalesOrderByPONumber($orderSn);

                if ($salesOrder) {
                    $deliveryNote = $salesOrder->delivery_note;

                    if ($deliveryNote) {
                        $this->erp->erpSubmitDeliveryNote($deliveryNote->name);
                    }

                    $this->erp->erpCreateSalesInvoice($salesOrder->name, 'shopee');
                }

                OrderStatusChange::create([
                    'provider' => 'shopee',
                    'order_number' => $orderSn,
                    'status' => 'shipped',
                ]);

                OrderShipped::dispatch($orderSn);
            } catch (\Throwable $e) {
                info("Mass ship: ERP update failed for {$orderSn}", ['error' => $e->getMessage()]);
            }
        }

        ShopeeOrders::clearCountCache();

        return response()->json([
            'success_list' => $allSuccess,
            'fail_list' => $allFail,
            'shipped_orders' => $shippedOrderSns->toArray(),
        ]);
    }
}
