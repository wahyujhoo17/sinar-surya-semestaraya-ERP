<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\PembayaranHutang;
use App\Models\PurchaseOrder;
use App\Models\ReturPembelian;
use App\Models\Supplier;
use App\Models\LogAktivitas;
use App\Exports\HutangUsahaExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class HutangUsahaController extends Controller
{
    /**
     * Display a listing of hutang usaha.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $baseQuery = PurchaseOrder::with('supplier')
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian', 'lunas'])
            ->menimbulkanHutang();

        // Filter by supplier if provided
        if ($request->has('supplier_id') && !empty($request->supplier_id)) {
            $baseQuery->where('supplier_id', $request->supplier_id);
        }

        // Filter by date range
        if ($request->has('start_date') && !empty($request->start_date)) {
            $baseQuery->whereDate('tanggal', '>=', $request->start_date);
        }

        if ($request->has('end_date') && !empty($request->end_date)) {
            $baseQuery->whereDate('tanggal', '<=', $request->end_date);
        }

        // Filter by status if provided
        if ($request->has('status') && !empty($request->status)) {
            $baseQuery->where('status_pembayaran', $request->status);
        }

        // Paginate results (15 per page)
        $purchaseOrders = (clone $baseQuery)->denganSisaHutang()->orderBy('tanggal', 'desc')->paginate(15)->withQueryString();

        // ── Summary stats (computed across ALL filtered rows, not just current page) ──
        $totalSisaHutang = PurchaseOrder::totalSisaHutang($baseQuery);

        $jumlahBelumLunas = (clone $baseQuery)
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
            ->count();

        $jumlahLunas = (clone $baseQuery)
            ->where('status_pembayaran', 'lunas')
            ->count();

        $suppliers = Supplier::orderBy('nama')->get();

        return view('keuangan.hutang_usaha.index', [
            'purchaseOrders'   => $purchaseOrders,
            'suppliers'        => $suppliers,
            'request'          => $request,
            'totalSisaHutang'  => $totalSisaHutang,
            'jumlahBelumLunas' => $jumlahBelumLunas,
            'jumlahLunas'      => $jumlahLunas,
        ]);
    }

    /**
     * Display details of a specific purchase order's debt.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $po = PurchaseOrder::with(['supplier', 'details', 'details.produk', 'user'])
            ->findOrFail($id);

        // Get payments for this PO via detail
        $payments = $po->daftarPembayaran();

        // Get returns for this PO
        $returns = ReturPembelian::where('purchase_order_id', $id)
            ->with(['details', 'details.produk', 'user', 'purchaseOrder.details'])
            ->orderBy('tanggal', 'desc')
            ->get();

        // Calculate totals
        ['dibayar' => $totalPayments, 'retur' => $totalReturValue, 'sisa' => $sisaHutang] = $po->rincianHutang();

        // Ambil log aktivitas untuk semua pembayaran pada PO ini
        $paymentIds = $payments->pluck('id')->toArray();
        $logs = LogAktivitas::where('modul', 'hutang_usaha')
            ->whereIn('data_id', $paymentIds)
            ->with('user')
            ->latest()
            ->get();

        return view('keuangan.hutang_usaha.show', [
            'po' => $po,
            'payments' => $payments,
            'returns' => $returns,
            'totalPayments' => $totalPayments,
            'totalReturValue' => $totalReturValue,
            'sisaHutang' => $sisaHutang,
            'logs' => $logs,
        ]);
    }

    /**
     * Export hutang usaha data to Excel.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export(Request $request)
    {
        return Excel::download(new HutangUsahaExport($request->all()), 'hutang_usaha_' . date('YmdHis') . '.xlsx');
    }

    /**
     * Generate PDF for hutang usaha data.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function generatePdf(Request $request)
    {
        $query = PurchaseOrder::with('supplier')
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian', 'lunas'])
            ->menimbulkanHutang()
            ->denganSisaHutang()
            ->orderBy('tanggal', 'desc');

        // Filter by supplier if provided
        if ($request->has('supplier_id') && !empty($request->supplier_id)) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filter by date range
        if ($request->has('start_date') && !empty($request->start_date)) {
            $query->whereDate('tanggal', '>=', $request->start_date);
        }

        if ($request->has('end_date') && !empty($request->end_date)) {
            $query->whereDate('tanggal', '<=', $request->end_date);
        }

        if ($request->has('status') && !empty($request->status)) {
            $query->where('status_pembayaran', $request->status);
        } else {
            // Default to only unpaid if no status filter is provided
            $query->whereIn('status_pembayaran', ['belum_bayar', 'sebagian']);
        }

        $purchaseOrders = $query->get();

        $totalSisaHutang = $purchaseOrders->sum(fn($po) => max(0, $po->sisa_hutang));
        $supplier = null;

        if ($request->has('supplier_id') && !empty($request->supplier_id)) {
            $supplier = Supplier::find($request->supplier_id);
        }

        $pdf = PDF::loadView('keuangan.hutang_usaha.pdf', [
            'purchaseOrders' => $purchaseOrders,
            'totalSisaHutang' => $totalSisaHutang,
            'supplier' => $supplier,
            'startDate' => $request->start_date,
            'endDate' => $request->end_date
        ]);

        // Set paper size to A4 landscape
        $pdf->setPaper('a4', 'landscape');

        // Set options for better rendering
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'defaultFont' => 'Arial',
            'isFontSubsettingEnabled' => true,
            'dpi' => 150,
            'debugPng' => false,
            'debugKeepTemp' => false,
            'debugCss' => false,
            'enable_php' => true,
        ]);

        return $pdf->stream('hutang_usaha_' . date('YmdHis') . '.pdf');
    }

    /**
     * Print a detailed view of a specific purchase order's debt.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function print($id)
    {
        $po = PurchaseOrder::with(['supplier', 'details', 'details.produk', 'user'])
            ->findOrFail($id);

        // Get payments for this PO via detail
        $payments = $po->daftarPembayaran();

        // Get returns for this PO
        $returns = ReturPembelian::where('purchase_order_id', $id)
            ->with(['details', 'details.produk', 'user', 'purchaseOrder.details'])
            ->orderBy('tanggal', 'desc')
            ->get();

        // Calculate totals
        ['dibayar' => $totalPayments, 'retur' => $totalReturValue, 'sisa' => $sisaHutang] = $po->rincianHutang();

        $pdf = PDF::loadView('keuangan.hutang_usaha.print', [
            'po' => $po,
            'payments' => $payments,
            'returns' => $returns,
            'totalPayments' => $totalPayments,
            'totalReturValue' => $totalReturValue,
            'sisaHutang' => $sisaHutang
        ]);

        return $pdf->stream('hutang_usaha_detail_' . $po->nomor . '.pdf');
    }

    /**
     * Display payment history for a specific purchase order.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function history($id)
    {
        $purchaseOrder = PurchaseOrder::with(['supplier', 'details', 'details.produk'])
            ->findOrFail($id);

        // Get payments for this PO via detail
        $pembayaran = $purchaseOrder->daftarPembayaran();

        // Get returns for this PO
        $retur = ReturPembelian::where('purchase_order_id', $id)
            ->with(['details', 'details.produk', 'user', 'purchaseOrder.details'])
            ->orderBy('tanggal', 'desc')
            ->get();

        // Calculate totals
        $rincian = $purchaseOrder->rincianHutang();
        $purchaseOrder->total_pembayaran = $rincian['dibayar'];
        $purchaseOrder->total_retur = $rincian['retur'];
        $purchaseOrder->sisa_hutang = $rincian['sisa'];

        return view('keuangan.hutang_usaha.history', [
            'purchaseOrder' => $purchaseOrder,
            'pembayaran' => $pembayaran,
            'retur' => $retur
        ]);
    }
}
