<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SalesOrder;
use App\Traits\LazadaTrait;
use App\Traits\OrdersTrait;
use Illuminate\Console\Command;

class LazadaAutoCancel extends Command
{
    use LazadaTrait, OrdersTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'laz:auto-cancel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically cancel ERP Documents once the Lazada Order has been canceled';

    public function __construct()
    {
        parent::__construct(); // Call the parent constructor
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        ini_set('max_execution_time', 3600);
        try {
            if (! config('lazada.auto_cancel')) {
                return null;
            }

            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => 'DESC',
                'offset' => 0,
                'limit' => 10,
                'status' => 'canceled',
            ];
            $canceled_orders = $this->lazGetOrders($parameters);

            if (! isset($canceled_orders->data->orders)) {
                return 0;
            }

            $order_numbers = collect($canceled_orders->data->orders)->pluck('order_number');
            $pending_to_cancel = SalesOrder::whereIn('po_no', $order_numbers)->where('customer', 'LAZADA E-SERVICES PHILIPPINES, INC.')->where('docstatus', 1)->pluck('po_no');

            $count = count($pending_to_cancel);
            if ($count > 0) {
                info('Lazada Auto-cancel Initialized...');

                info('No. of orders to cancel: '.$count);
                foreach ($pending_to_cancel as $order_number) {
                    $cancellation_array[$order_number] = $this->cancelERPDocuments($order_number, 'LAZADA E-SERVICES PHILIPPINES, INC.');
                }

                info($cancellation_array);

                info('Lazada Auto-cancel Complete...');
            }
        } catch (\Throwable $th) {
            info('Lazada Auto-cancel Error: '.$th->getMessage());
        }
    }
}
