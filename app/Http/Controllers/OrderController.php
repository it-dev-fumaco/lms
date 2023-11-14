<?php

namespace App\Http\Controllers;

use App\Traits\ERPTrait;
use Illuminate\Http\Request;
use App\Traits\LazadaTrait;

class OrderController extends Controller
{
    use LazadaTrait;
    use ERPTrait;

    public function confirmOrder(Request $request) {
        try {
            $orderId = $request->orderId;
            
            $lazResponse = $this->lazPack($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                
                $this->erpCreateSalesOrder($orderId);
            } else {
                throw new \Exception($lazResponse->message);
            }

            return response()->json([ 'message' => 'Order Confirmed.' ], 200);
        } catch (\Throwable $th) {
            return response()->json([ 'message' => 'An error occured while updating order.' ], 500);
        }
    }

    public function readyToShip(Request $request) {
        try {
            $salesOrderId = $request->salesOrderId;
            $orderId = $request->orderId;

            $lazResponse = $this->lazReadyToShip($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                
                $this->erpCreateDeliveryNote($salesOrderId);
            } else {
                throw new \Exception($lazResponse->message);
            }

            return response()->json([ 'message' => 'Ready to Ship.' ], 200);
        } catch (\Throwable $th) {
            return response()->json([ 'message' => 'An error occured while updating order.' ], 500);
        }
    }

    public function printAWB(Request $request) {
        try {
            $orderId = $request->orderId;
            
            $lazResponse = $this->lazPrintAWB($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
            } else {
                throw new \Exception($lazResponse->message);
            }

            return response()->json([ 'message' => 'Print AWB.', 'url' => $lazResponse->result->data->pdf_url], 200);
        } catch (\Throwable $th) {
            return response()->json([ 'message' => 'An error occured while updating order.' ], 500);
        }
    }
}
