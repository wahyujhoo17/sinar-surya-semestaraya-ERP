<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PembayaranHutang;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    /**
     * Get unpaid or partially paid purchase orders for a supplier
     */
    public function getBySupplier($supplierId)
    {
        $purchaseOrders = PurchaseOrder::where('supplier_id', $supplierId)
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
            ->where('status', '!=', 'dibatalkan')
            ->denganSisaHutang()
            ->orderBy('tanggal', 'asc')
            ->get();

        $result = [];

        foreach ($purchaseOrders as $po) {
            $sisaHutang = (float) $po->sisa_hutang;

            // Only include PO if there's remaining debt
            if ($sisaHutang > 0) {
                $result[] = [
                    'id' => $po->id,
                    'nomor' => $po->nomor,
                    'tanggal' => $po->tanggal,
                    'total' => $po->total,
                    'sisa_hutang' => $sisaHutang
                ];
            }
        }

        return response()->json($result);
    }
}