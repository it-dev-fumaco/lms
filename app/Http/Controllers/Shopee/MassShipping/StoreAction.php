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
        $groups = $request->input('groups', []);

        if (empty($groups)) {
            return response()->json(['error' => 'No groups provided'], 422);
        }

        info('POST /shopee/mass-ship', [
            'group_count' => count($groups),
        ]);

        $shopee = new ShopeeConnector;
        $allSuccess = [];
        $allFail = [];
        $allOrderSns = [];

        foreach ($groups as $group) {
            $packageList = $group['package_list'] ?? [];
            $pickup = $group['pickup'] ?? null;
            $dropoff = $group['dropoff'] ?? null;
            $orderSns = $group['order_sns'] ?? [];

            if (empty($packageList)) {
                continue;
            }

            $allOrderSns = array_merge($allOrderSns, $orderSns);

            // Ship in chunks of 50 (API limit)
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

                if (! empty($data['error']) && empty($data['response'])) {
                    $allFail[] = [
                        'package_number' => 'group:'.($group['shipping_carrier'] ?? 'unknown'),
                        'fail_reason' => $data['message'] ?? $data['error'],
                    ];

                    continue;
                }

                $successList = $data['response']['success_list'] ?? [];
                $failList = $data['response']['fail_list'] ?? [];

                $allSuccess = array_merge($allSuccess, $successList);
                $allFail = array_merge($allFail, $failList);
            }
        }

        // Build a map of package_number -> order_sn
        $allOrderSns = array_unique($allOrderSns);
        $orders = (new ShopeeOrders)->findByIds($allOrderSns);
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
