<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\SalesOrder;
use App\Models\Karyawan;
use App\Models\SalesOrderDetail;
use App\Models\PembayaranPiutang;
use App\Models\Customer;
use App\Models\LogAktivitas;
use App\Models\UangMukaPenjualan;
use App\Models\UangMukaAplikasi;
use App\Models\JurnalUmum;
use App\Models\AccountingConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\DirekturUtamaService;
use App\Services\PDFInvoiceSinarSuryaTemplate;


class InvoiceController extends Controller
{
    /**
     * Helper untuk mencatat log aktivitas user
     */
    private function logUserAktivitas($aktivitas, $modul, $data_id = null, $detail = null)
    {
        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => $aktivitas,
            'modul' => $modul,
            'data_id' => $data_id,
            'ip_address' => request()->ip(),
            'detail' => $detail ? (is_array($detail) ? json_encode($detail) : $detail) : null,
        ]);
    }

    private function getDirekturUtama()
    {
        return DirekturUtamaService::getDirekturUtama();
    }

    private function generateNewInvoiceNumber()
    {
        $prefix = get_document_prefix('invoice') . '-';
        $date = now()->format('Ym');
        $pattern = $prefix . $date . '-';

        // MySQL compatible query - extract numeric sequence after pattern
        $lastInvoice = DB::table('invoice')
            ->where('nomor', 'like', $pattern . '%')
            ->selectRaw('MAX(CAST(SUBSTRING(nomor, ' . (strlen($pattern) + 1) . ') AS UNSIGNED)) as last_num')
            ->first();

        $newNumberSuffix = '0001';
        if ($lastInvoice && !is_null($lastInvoice->last_num)) {
            $newNumberSuffix = str_pad($lastInvoice->last_num + 1, 4, '0', STR_PAD_LEFT);
        }

        return $prefix . $date . '-' . $newNumberSuffix;
    }



    public function index(Request $request)
    {
        $query = null;

        if (Auth::user()->hasRole('admin') || Auth::user()->hasRole('manager_penjualan') || Auth::user()->hasRole('admin_penjualan')) {
            $query = Invoice::with(['customer.sales', 'salesOrder']);
        } else {
            $query = Invoice::with(['customer.sales', 'salesOrder'])->where('user_id', Auth::id());
        }

        // Check if this is for credit application
        $notaKreditId = $request->filled('nota_kredit_id') ? $request->nota_kredit_id : null;
        $notaKredit = null;

        if ($notaKreditId) {
            $notaKredit = \App\Models\NotaKredit::find($notaKreditId);
            // Filter by customer if nota kredit is found
            if ($notaKredit && $notaKredit->customer_id) {
                $query->where('customer_id', $notaKredit->customer_id);

                // Only show invoices that are not fully paid
                $query->where('status', '!=', 'lunas');

                // Only show invoices that haven't received the full credit from this nota kredit
                $query->whereRaw('(invoice.total - COALESCE(invoice.kredit_terapkan, 0)) > 0');

                // Debug log to verify filter is applied
                Log::info('Filtering invoices for nota kredit', [
                    'nota_kredit_id' => $notaKreditId,
                    'customer_id' => $notaKredit->customer_id,
                    'query' => $query->toSql(),
                    'query_bindings' => $query->getBindings()
                ]);
            }
        }

        $sort = $request->get('sort', 'tanggal');
        $direction = $request->get('direction', 'desc');

        // Map frontend sort field names to database column names
        $sortMapping = [
            'no' => 'nomor',
            'no_invoice' => 'nomor',
            'no_so' => 'no_so',
            'tanggal' => 'tanggal',
            'customer' => 'customer_id',
            'kontak' => 'customer_id',
            'status' => 'status',
            'jatuh_tempo' => 'jatuh_tempo',
            'total' => 'total'
        ];

        // Get the actual database column name to sort by
        $dbSortField = $sortMapping[$sort] ?? $sort;

        // Apply sorting
        if (in_array($dbSortField, ['nomor', 'tanggal', 'status', 'jatuh_tempo', 'total'])) {
            $query->orderBy($dbSortField, $direction);
        } elseif ($sort === 'customer' || $sort === 'kontak') {
            // Join with customer table to sort by customer name
            $query->leftJoin('customer', 'invoice.customer_id', '=', 'customer.id')
                ->orderBy('customer.nama', $direction)
                ->select('invoice.*');
        } elseif ($sort === 'no_so') {
            // Join with sales order table to sort by sales order number
            $query->leftJoin('sales_order', 'invoice.sales_order_id', '=', 'sales_order.id')
                ->orderBy('sales_order.nomor', $direction)
                ->select('invoice.*');
        } else {
            $query->orderBy('tanggal', 'desc');
        }

        // Apply search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('salesOrder', function ($q_salesOrder) use ($search) {
                        $q_salesOrder->where('nomor', 'like', "%{$search}%");
                    })
                    ->orWhereHas('customer', function ($q_customer) use ($search) {
                        $q_customer->where('nama', 'like', "%{$search}%")
                            ->orWhere('company', 'like', "%{$search}%");
                    });

                if (is_numeric($search)) {
                    $q->orWhere('total', '=', $search);
                }
            });
        }

        // Apply status filter
        if ($request->filled('status') && $request->status !== 'all' && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Apply date filtering
        if ($request->filled('tanggal_awal')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_awal);
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_akhir);
        }
        // If periode is set but no explicit dates, calculate the date range
        elseif ($request->filled('periode') && $request->periode !== 'custom' && !$request->filled('tanggal_awal')) {
            $today = now();
            $startDate = null;
            $endDate = $today;

            switch ($request->periode) {
                case 'today':
                    $startDate = $today->copy();
                    break;
                case 'yesterday':
                    $startDate = $today->copy()->subDay();
                    $endDate = $startDate->copy();
                    break;
                case 'this_week':
                    $startDate = $today->copy()->startOfWeek();
                    break;
                case 'last_week':
                    $startDate = $today->copy()->subWeek()->startOfWeek();
                    $endDate = $today->copy()->subWeek()->endOfWeek();
                    break;
                case 'this_month':
                    $startDate = $today->copy()->startOfMonth();
                    break;
                case 'last_month':
                    $startDate = $today->copy()->subMonth()->startOfMonth();
                    $endDate = $today->copy()->subMonth()->endOfMonth();
                    break;
                case 'this_year':
                    $startDate = $today->copy()->startOfYear();
                    break;
            }

            if ($startDate) {
                $query->whereDate('tanggal', '>=', $startDate->format('Y-m-d'))
                    ->whereDate('tanggal', '<=', $endDate->format('Y-m-d'));
            }
        }

        try {
            $invoices = $query->paginate(10)->withQueryString();

            if ($request->ajax()) {
                return response()->json([
                    'table_html' => view('penjualan.invoice._table', compact('invoices', 'sort', 'direction', 'notaKreditId'))->render(),
                    'pagination_html' => view('vendor.pagination.tailwind-custom', ['paginator' => $invoices])->render(),
                    'sort_field' => $sort,
                    'sort_direction' => $direction,
                ]);
            }

            return view('penjualan.invoice.index', compact('invoices', 'sort', 'direction', 'notaKreditId', 'notaKredit'));
        } catch (\Exception $e) {
            Log::error('Error in invoice index: ' . $e->getMessage() . "\n" . $e->getTraceAsString());

            $userFriendlyMessage = 'Terjadi kesalahan saat memuat data. Silakan coba lagi.';

            if (app()->environment('local', 'development', 'staging')) {
                $userFriendlyMessage .= ' Detail: ' . $e->getMessage();
            }

            if ($request->ajax()) {
                return response()->json([
                    'table_html' => '<tr><td colspan="7" class="px-6 py-4 text-center text-red-500">Terjadi kesalahan saat memuat data. Silakan muat ulang halaman ini.</td></tr>',
                    'pagination_html' => '',
                    'error' => $userFriendlyMessage
                ], 500);
            }

            return view('penjualan.invoice.index', [
                'invoices' => collect([]),
                'sort' => $sort,
                'direction' => $direction,
                'error' => $userFriendlyMessage
            ]);
        }
    }

    public function create()
    {
        // Get sales orders that are not fully invoiced
        $salesOrders = SalesOrder::with('customer')
            ->whereRaw('(
                SELECT COALESCE(SUM(total), 0) 
                FROM invoice 
                WHERE invoice.sales_order_id = sales_order.id
            ) < sales_order.total')
            ->orderBy('tanggal', 'desc')
            ->get();

        $nomor = $this->generateNewInvoiceNumber();

        // Get customers for uang muka lookup
        $customers = Customer::orderBy('nama')->get();

        // Get bank accounts for invoice using helper functions
        $bankAccounts = get_bank_accounts_for_invoice();
        $primaryBank = get_primary_bank_account();

        return view('penjualan.invoice.create', compact('salesOrders', 'nomor', 'customers', 'bankAccounts', 'primaryBank'));
    }

    public function getSalesOrderData($id)
    {
        try {
            $salesOrder = SalesOrder::with(['customer'])->findOrFail($id);

            // Hitung total invoice yang sudah ada untuk sales order ini
            $totalInvoiced = Invoice::where('sales_order_id', $id)->sum('total');

            // Hitung sisa yang belum di-invoice
            $sisaInvoice = $salesOrder->total - $totalInvoiced;

            // Jika sisa invoice <= 0, berarti sudah fully invoiced
            if ($sisaInvoice <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sales Order ini sudah fully invoiced',
                    'total_sales_order' => $salesOrder->total,
                    'total_invoiced' => $totalInvoiced,
                    'sisa_invoice' => $sisaInvoice
                ], 400);
            }

            // Hitung proporsi (untuk info response JSON)
            $proporsiSisa = $salesOrder->total > 0 ? $sisaInvoice / $salesOrder->total : 0;

            $rawDetails = SalesOrderDetail::with(['produk', 'satuan', 'bundle', 'childDetails', 'parentDetail'])
                ->where('sales_order_id', $id)
                ->get();

            $processedDetails = collect();
            $bundleGroups = [];

            // Group missing parents
            foreach ($rawDetails as $detail) {
                if ($detail->bundle_id && $detail->is_bundle_item && !$detail->parent_detail_id && $detail->item_type !== 'bundle') {
                    $bundleGroups[$detail->bundle_id][] = $detail;
                } else {
                    $processedDetails->push($detail);
                }
            }

            // Create virtual parents
            foreach ($bundleGroups as $bundleId => $bundleItems) {
                $bundle = \App\Models\ProductBundle::find($bundleId);
                $bundleName = $bundle ? $bundle->nama : 'Bundle Package';
                
                // Estimate qty from the first item if bundle definition exists
                // For simplicity we just set the virtual parent qty to 1 (assuming 1 bundle ordered)
                // The price and subtotal will be the sum of children
                $virtualParentId = 'virtual_bundle_' . $bundleId;
                
                $totalOriginalSubtotal = 0;
                
                // First pass to calculate totals
                foreach ($bundleItems as $bItem) {
                    $totalOriginalSubtotal += $bItem->subtotal;
                }

                $virtualParent = [
                    'sales_order_detail_id' => $virtualParentId,
                    'produk_id' => null,
                    'nama_produk' => 'PAKET: ' . $bundleName,
                    'satuan' => 'Paket',
                    'qty' => 1,
                    'original_qty' => 1,
                    'max_available_qty' => 1,
                    'harga' => $totalOriginalSubtotal,
                    'diskon' => 0,
                    'subtotal' => 0, // Will sum up later
                    'subtotal_original' => $totalOriginalSubtotal,
                    'item_type' => 'bundle',
                    'bundle_id' => $bundleId,
                    'is_bundle_item' => false,
                    'parent_detail_id' => null,
                    'bundle_name' => $bundleName,
                    'is_virtual_parent' => true,
                ];

                $processedDetails->push($virtualParent);

                // Add children with parent_detail_id = virtualParentId
                foreach ($bundleItems as $bItem) {
                    $bItem->parent_detail_id = $virtualParentId;
                    $bItem->is_virtual_child = true;
                    $processedDetails->push($bItem);
                }
            }

            $details = $processedDetails->map(function ($detail) use ($id) {
                // If it's already an array (virtual parent), return it directly after updating its proportional subtotal
                if (is_array($detail)) {
                    if (isset($detail['is_virtual_parent']) && $detail['is_virtual_parent']) {
                        return $detail;
                    }
                    return $detail;
                }

                // Hitung qty yang sudah di-invoice untuk produk ini
                $qtyAlreadyInvoicedQuery = InvoiceDetail::join('invoice', 'invoice.id', '=', 'invoice_detail.invoice_id')
                    ->where('invoice.sales_order_id', $id)
                    ->where('invoice_detail.produk_id', $detail->produk_id)
                    ->where('invoice_detail.is_bundle_item', $detail->is_bundle_item ? 1 : 0);
                    
                if ($detail->bundle_id) {
                    $qtyAlreadyInvoicedQuery->where('invoice_detail.bundle_id', $detail->bundle_id);
                } else {
                    $qtyAlreadyInvoicedQuery->whereNull('invoice_detail.bundle_id');
                }
                
                $qtyAlreadyInvoiced = $qtyAlreadyInvoicedQuery->sum('invoice_detail.quantity');

                // Hitung qty yang tersedia untuk di-invoice
                $qtyAvailable = $detail->quantity - $qtyAlreadyInvoiced;

                // Hitung subtotal berdasarkan proporsi kuantitas yang tersisa
                $subtotalProporsional = 0;
                if ($detail->quantity > 0) {
                    $proporsiQty = $qtyAvailable / $detail->quantity;
                    $subtotalProporsional = round($detail->subtotal * $proporsiQty);
                }

                // Item biasa yang sebagian sudah di-invoice: pakai SISA nilai SO (nilai SO - yang sudah di-invoice)
                // agar total semua invoice tepat sama dengan SO (tanpa selisih pembulatan)
                if (!$detail->is_bundle_item && !$detail->bundle_id && $qtyAlreadyInvoiced > 0 && $qtyAvailable > 0) {
                    $subtotalSudahInvoice = (float) (clone $qtyAlreadyInvoicedQuery)->sum('invoice_detail.subtotal');
                    $sisaNilai = round((float) $detail->subtotal - $subtotalSudahInvoice, 2);
                    if ($sisaNilai >= 0 && abs($sisaNilai - $subtotalProporsional) <= 5) {
                        $subtotalProporsional = $sisaNilai;
                    }
                }

                return [
                    'sales_order_detail_id' => $detail->id,
                    'produk_id' => $detail->produk_id,
                    'nama_produk' => $detail->produk ? $detail->produk->nama : $detail->deskripsi,
                    'satuan' => $detail->satuan ? $detail->satuan->nama : '',
                    'qty' => $qtyAvailable, // Qty yang tersedia untuk di-invoice
                    'original_qty' => $detail->quantity, // Qty asli dari SO
                    'max_available_qty' => $qtyAvailable, // Qty maksimum yang bisa di-invoice
                    'harga' => $detail->harga,
                    'diskon' => $detail->diskon_persen,
                    'subtotal' => $subtotalProporsional,
                    'subtotal_original' => $detail->subtotal, // Simpan subtotal asli untuk referensi
                    'item_type' => $detail->item_type,
                    'bundle_id' => $detail->bundle_id,
                    'is_bundle_item' => $detail->is_bundle_item,
                    'parent_detail_id' => $detail->parent_detail_id,
                    'bundle_name' => $detail->is_bundle_item && $detail->parentDetail ? ($detail->parentDetail->produk ? $detail->parentDetail->produk->nama : 'Bundle') : ($detail->produk ? $detail->produk->nama : 'Bundle'),
                    'is_virtual_child' => $detail->is_virtual_child ?? false,
                ];
            })
            ->filter(function ($item) {
                // Filter hanya item yang masih memiliki qty tersedia
                return $item['qty'] > 0;
            })
            ->values() // Re-index array
            ->toArray(); // Convert to plain array for modification

            // Calculate virtual parent subtotals based on children
            foreach ($details as $key => $item) {
                if (isset($item['is_virtual_parent']) && $item['is_virtual_parent']) {
                    $childrenSubtotals = 0;
                    $hasChildren = false;
                    foreach ($details as $childKey => $childItem) {
                        if (isset($childItem['parent_detail_id']) && $childItem['parent_detail_id'] === $item['sales_order_detail_id']) {
                            $childrenSubtotals += $childItem['subtotal'];
                            $hasChildren = true;
                            
                            // Absorb children price into parent
                            $details[$childKey]['subtotal'] = 0;
                            $details[$childKey]['harga'] = 0;
                        }
                    }
                    
                    if (!$hasChildren) {
                        // Remove virtual parent if it has no children left (all fully invoiced)
                        unset($details[$key]);
                    } else {
                        // Qty paket sebenarnya = sisa qty isi bundle / qty per paket (definisi bundle).
                        // Jika definisi tidak valid, tetap 1 paket seperti sebelumnya.
                        $paket = null;
                        $soPaket = null;
                        $bundlePackageInfo = $this->getBundlePackageInfo((int) $id, (int) $item['bundle_id']);
                        if ($bundlePackageInfo) {
                            $childQty = [];
                            foreach ($details as $childItem) {
                                if (isset($childItem['parent_detail_id']) && $childItem['parent_detail_id'] === $item['sales_order_detail_id']) {
                                    $childQty[$childItem['produk_id']] = ($childQty[$childItem['produk_id']] ?? 0) + (float) $childItem['qty'];
                                }
                            }
                            $paket = $this->countPaket($childQty, $bundlePackageInfo['per_paket']);
                            $soPaket = $bundlePackageInfo['so_paket'];
                        }
                        $paket = $paket ?: 1;

                        // Nilai paket = SISA nilai bundle di SO (nilai bundle SO - nilai bundle yang sudah di-invoice),
                        // bukan jumlah pembulatan per item isi, agar tidak ada selisih Rp terhadap SO
                        if ($bundlePackageInfo) {
                            $nilaiBundleSudahInvoice = (float) InvoiceDetail::join('invoice', 'invoice.id', '=', 'invoice_detail.invoice_id')
                                ->where('invoice.sales_order_id', $id)
                                ->where('invoice_detail.bundle_id', $item['bundle_id'])
                                ->where('invoice_detail.item_type', 'bundle')
                                ->sum('invoice_detail.subtotal');
                            $sisaNilaiBundle = round($bundlePackageInfo['so_value'] - $nilaiBundleSudahInvoice, 2);
                            if ($sisaNilaiBundle >= 0 && abs($sisaNilaiBundle - $childrenSubtotals) <= 5) {
                                $childrenSubtotals = $sisaNilaiBundle;
                            }
                        }

                        $details[$key]['qty'] = $paket;
                        $details[$key]['max_available_qty'] = $paket;
                        $details[$key]['original_qty'] = $soPaket ?? 1;
                        $details[$key]['subtotal'] = $childrenSubtotals;
                        $details[$key]['harga'] = round($childrenSubtotals / $paket, 2); // Harga per paket
                    }
                }
            }
            
            // Re-index array again after possible unsets
            $details = array_values($details);

            // Hitung tanggal jatuh tempo berdasarkan terms pembayaran dari sales order
            $jatuhTempo = now()->format('Y-m-d');
            if ($salesOrder->terms_pembayaran_hari) {
                $jatuhTempo = now()->addDays($salesOrder->terms_pembayaran_hari)->format('Y-m-d');
            }

            return response()->json([
                'success' => true,
                'sales_order' => $salesOrder,
                'details' => $details,
                // Data invoice penutup: dipakai agar diskon & PPN invoice terakhir = sisa SO (tanpa selisih pembulatan)
                'penutup' => $this->getSoInvoiceRemainder((int) $id),
                'jatuh_tempo' => $jatuhTempo,
                'terms_pembayaran' => $salesOrder->terms_pembayaran,
                'invoice_info' => [
                    'total_sales_order' => $salesOrder->total,
                    'total_invoiced' => $totalInvoiced,
                    'sisa_invoice' => $sisaInvoice,
                    'proporsi_sisa' => $proporsiSisa
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getSalesOrderData: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Data sales order tidak ditemukan',
                'error' => app()->environment('local') ? $e->getMessage() : null
            ], 404);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'nomor' => 'required|unique:invoice,nomor',
            'tanggal' => 'required|date',
            'sales_order_id' => 'required|exists:sales_order,id',
            'customer_id' => 'required|exists:customer,id',
            'jatuh_tempo' => 'required|date',
            'status' => 'required|in:belum_bayar,sebagian,lunas',
            'subtotal' => 'required|numeric',
            'diskon_persen' => 'nullable|numeric|max:100',
            'diskon_nominal' => 'nullable|numeric',
            'ppn' => 'nullable|numeric|min:0',
            'ongkos_kirim' => 'nullable|numeric|min:0',
            'total' => 'required|numeric',
            'items' => 'required|array',
            'items.*.produk_id' => 'nullable|exists:produk,id',
            'items.*.nama_produk' => 'required|string',
            'items.*.satuan' => 'nullable|string',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.harga' => 'required|numeric|min:0',
            'items.*.diskon' => 'nullable|numeric|max:100',
            'items.*.subtotal' => 'required|numeric|min:0',
            'gunakan_uang_muka' => 'nullable|boolean',
            'uang_muka_terpilih' => 'nullable|array',
            'uang_muka_terpilih.*' => 'nullable|exists:uang_muka_penjualan,id',
        ]);

        // Custom validation for qty based on available stock
        $validationResponse = $this->validateInvoiceQuantities($request);
        if ($validationResponse) {
            return $validationResponse;
        }

        // Invoice penutup (menghabiskan sisa SO): diskon & PPN = sisa SO agar total semua invoice tepat sama dengan SO
        $storeSubtotal = (float) $request->subtotal;
        $storeDiskon = (float) ($request->diskon_nominal ?? 0);
        $storePpn = (float) ($request->ppn ?? 0);
        $storeTotal = (float) $request->total;
        $penutup = $this->getSoInvoiceRemainder((int) $request->sales_order_id);
        $adjDiskon = $this->closingDiskon($penutup, $storeSubtotal, (float) ($request->diskon_persen ?? 0), $storeDiskon);
        $adjPpn = $this->closingPpn($penutup, $storeSubtotal, $storePpn);
        if (abs($adjDiskon - $storeDiskon) > 0.001 || abs($adjPpn - $storePpn) > 0.001) {
            $storeDiskon = $adjDiskon;
            $storePpn = $adjPpn;
            $storeTotal = round($storeSubtotal - $storeDiskon + $storePpn + (float) ($request->ongkos_kirim ?? 0), 2);
        }

        DB::beginTransaction();

        try {
            // Create invoice
            $invoice = Invoice::create([
                'nomor' => $request->nomor,
                'tanggal' => $request->tanggal,
                'sales_order_id' => $request->sales_order_id,
                'customer_id' => $request->customer_id,
                'user_id' => Auth::id(),
                'subtotal' => $storeSubtotal,
                'diskon_persen' => $request->diskon_persen ?? 0,
                'diskon_nominal' => $storeDiskon,
                'ppn' => $storePpn,
                'ongkos_kirim' => $request->ongkos_kirim ?? 0,
                'total' => $storeTotal,
                'uang_muka_terapkan' => 0, // Initialize
                'sisa_tagihan' => $storeTotal, // Initialize with total
                'jatuh_tempo' => $request->jatuh_tempo,
                'status' => $request->status,
                'catatan' => $request->catatan,
                'syarat_ketentuan' => $request->syarat_ketentuan,
            ]);

            // Create invoice details
            $parentMap = []; // Maps sales_order_detail_id to new invoice_detail.id

            foreach ($request->items as $item) {
                // Determine the correct parent_detail_id
                $formParentId = $item['parent_detail_id'] ?? null;
                $dbParentId = null;
                
                if ($formParentId && isset($parentMap[$formParentId])) {
                    $dbParentId = $parentMap[$formParentId];
                }

                $invoiceDetail = InvoiceDetail::create([
                    'invoice_id' => $invoice->id,
                    'produk_id' => $item['produk_id'] ?? null,
                    'deskripsi' => $item['nama_produk'] ?? null,
                    'quantity' => $item['qty'] ?? 0,
                    'satuan_id' => isset($item['satuan']) && $item['satuan'] ? (\App\Models\Satuan::where('nama', $item['satuan'])->first()->id ?? null) : null,
                    'harga' => $item['harga'] ?? 0,
                    'diskon_persen' => $item['diskon'] ?? 0,
                    'diskon_nominal' => (($item['harga'] ?? 0) * ($item['qty'] ?? 0) * ($item['diskon'] ?? 0)) / 100,
                    'subtotal' => $item['subtotal'] ?? 0,
                    'item_type' => $item['item_type'] ?? 'produk',
                    'bundle_id' => $item['bundle_id'] ?? null,
                    'is_bundle_item' => filter_var($item['is_bundle_item'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'parent_detail_id' => $dbParentId,
                ]);

                // If this item is a bundle parent, store its new ID in the map
                $itemType = $item['item_type'] ?? 'produk';
                if ($itemType === 'bundle') {
                    // For real bundle parent, use its sales_order_detail_id.
                    // For virtual parent, the 'sales_order_detail_id' might not be in the request directly if it wasn't hidden input?
                    // Wait, we need the sales_order_detail_id from the form! Let's check if we added it in create.blade.php.
                    // If not, we can use a temporary identifier or just rely on the form data.
                    $soDetailId = $item['sales_order_detail_id'] ?? null;
                    if ($soDetailId) {
                        $parentMap[$soDetailId] = $invoiceDetail->id;
                    }
                }
            }

            // Aplikasikan uang muka jika user memilih untuk menggunakan uang muka
            if ($request->filled('gunakan_uang_muka') && $request->gunakan_uang_muka) {
                if ($request->filled('uang_muka_terpilih') && !empty($request->uang_muka_terpilih)) {
                    $this->applySelectedAdvancePayments($invoice, $request->uang_muka_terpilih);
                } else {
                    $this->autoApplyAdvancePayment($invoice);
                }
            }

            // Update sales order status if needed
            $this->updateSalesOrderStatus($request->sales_order_id);

            // Log activity
            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Membuat invoice baru: ' . $request->nomor,
                'modul' => 'invoice',
                'data_id' => $invoice->id,
            ]);

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Membuat invoice baru: ' . $request->nomor,
                'modul' => 'sales_order',
                'data_id' => $request->sales_order_id,
            ]);

            DB::commit();

            return redirect()
                ->route('penjualan.invoice.show', $invoice->id)
                ->with('success', 'Invoice berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating invoice: ' . $e->getMessage() . "\n" . $e->getTraceAsString());

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat membuat invoice. ' . (app()->environment('local') ? $e->getMessage() : ''));
        }
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['customer', 'salesOrder', 'details', 'pembayaranPiutang', 'pembayaranTanpaRincian']);

        // Load applied advance payments
        $appliedAdvances = UangMukaAplikasi::where('invoice_id', $invoice->id)
            ->with('uangMukaPenjualan')
            ->get();
            
        $rekeningBanks = \App\Models\RekeningBank::where('is_aktif', true)->get();

        $daftarPembayaran = $invoice->daftarPembayaran();

        return view('penjualan.invoice.show', compact('invoice', 'appliedAdvances', 'rekeningBanks', 'daftarPembayaran'));
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['customer', 'salesOrder', 'details.produk']);

        // Batas qty per baris yang boleh diubah: qty SO dikurangi qty di invoice lain dari SO yang sama
        $editableDetails = $invoice->details->filter(fn($detail) => $this->isQtyEditableDetail($detail));
        $availableQty = $this->getAvailableQtyForInvoice($invoice, $editableDetails->pluck('produk_id')->unique()->all());

        $qtyLimits = [];
        foreach ($editableDetails as $detail) {
            $otherLinesQty = $editableDetails
                ->where('produk_id', $detail->produk_id)
                ->where('id', '!=', $detail->id)
                ->sum('quantity');
            // Jangan lebih kecil dari qty saat ini, agar invoice lama yang sudah melebihi SO tetap bisa disimpan
            $qtyLimits[$detail->id] = max(
                (float) $detail->quantity,
                round(($availableQty[$detail->produk_id] ?? 0) - $otherLinesQty, 2)
            );
        }

        // Item biasa satu-satunya untuk produknya: jika qty = sisa qty SO, subtotal = sisa nilai SO
        $remainingSubtotal = $this->getRemainingSubtotalForInvoice($invoice, $editableDetails->pluck('produk_id')->unique()->all());
        $qtyClosing = [];
        foreach ($editableDetails as $detail) {
            if ($editableDetails->where('produk_id', $detail->produk_id)->count() === 1) {
                $qtyClosing[$detail->id] = [
                    'sisa_qty' => round($availableQty[$detail->produk_id] ?? 0, 2),
                    'closing_subtotal' => $remainingSubtotal[$detail->produk_id] ?? null,
                ];
            }
        }

        // Data invoice penutup (diskon & PPN = sisa SO)
        $penutup = $this->getSoInvoiceRemainder((int) $invoice->sales_order_id, $invoice->id);

        // Bundle: yang diubah qty paketnya, isi bundle mengikuti otomatis
        $bundleInfo = [];
        foreach ($invoice->details->filter(fn($detail) => $this->isBundleParentDetail($detail)) as $parent) {
            $state = $this->getInvoiceBundleState($invoice, $parent);
            if ($state) {
                $bundleInfo[$parent->id] = $state;
            }
        }

        $ppnRate = $this->getInvoicePpnRate($invoice);

        return view('penjualan.invoice.edit', compact('invoice', 'qtyLimits', 'qtyClosing', 'bundleInfo', 'penutup', 'ppnRate'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'jatuh_tempo' => 'required|date',
            'status' => 'required|in:belum_bayar,sebagian',
            'subtotal' => 'required|numeric',
            'diskon_persen' => 'nullable|numeric|max:100',
            'diskon_nominal' => 'nullable|numeric',
            'ppn' => 'nullable|numeric|min:0',
            'ongkos_kirim' => 'nullable|numeric|min:0',
            'total' => 'required|numeric',
            'gunakan_uang_muka' => 'nullable|boolean',
            'cara_aplikasi_uang_muka' => 'nullable|in:otomatis,manual',
            'uang_muka_terpilih' => 'nullable|array',
            'uang_muka_terpilih.*' => 'exists:uang_muka_penjualan,id',
            'items' => 'nullable|array',
            'items.*.id' => 'required_with:items|integer',
            'items.*.qty' => 'nullable|numeric|min:0.01',
        ]);

        $invoice->load(['details', 'salesOrder']);

        // --- Perubahan qty item biasa & qty paket bundle ---
        $requestedQty = collect($request->input('items', []))
            ->filter(fn($item) => isset($item['id'], $item['qty']) && $item['qty'] !== '')
            ->mapWithKeys(fn($item) => [(int) $item['id'] => round((float) $item['qty'], 2)]);

        $qtyChanges = [];
        foreach ($invoice->details as $detail) {
            if (!$this->isQtyEditableDetail($detail) || !$requestedQty->has($detail->id)) {
                continue;
            }

            $newQty = $requestedQty[$detail->id];
            if (abs($newQty - (float) $detail->quantity) < 0.001) {
                continue;
            }

            $harga = (float) $detail->harga;
            $diskonPersenItem = (float) $detail->diskon_persen;

            $subtotalBaru = round($harga * $newQty * (1 - $diskonPersenItem / 100));
            $qtyChanges[$detail->id] = [
                'kind' => 'produk',
                'old' => (float) $detail->quantity,
                'new' => $newQty,
                'subtotal' => $subtotalBaru,
                'fields' => [
                    'quantity' => $newQty,
                    'diskon_nominal' => ($harga * $newQty * $diskonPersenItem) / 100,
                    'subtotal' => $subtotalBaru,
                ],
            ];
        }

        // Bundle: qty paket diubah, nilai paket proporsional terhadap nilai bundle di SO, isi bundle mengikuti
        $qtyErrors = [];
        $paketNormalisasi = [];
        foreach ($invoice->details as $parent) {
            if (!$this->isBundleParentDetail($parent)) {
                continue;
            }

            $state = $this->getInvoiceBundleState($invoice, $parent);
            if (!$state) {
                continue; // Definisi paket tidak valid: bundle tetap dikunci
            }

            // Hanya form edit versi baru yang mengirim qty dalam satuan paket (penanda qty_paket_aktif).
            // Form lama mengirim qty tersimpan (1 untuk invoice lama) dan tidak boleh dianggap perubahan paket.
            $newPaket = ($request->boolean('qty_paket_aktif') && $requestedQty->has($parent->id))
                ? $requestedQty[$parent->id]
                : (float) $state['paket'];
            if ($newPaket < 1 || abs($newPaket - round($newPaket)) > 0.001) {
                $qtyErrors[] = "{$parent->deskripsi}: qty paket harus bilangan bulat minimal 1";
                continue;
            }
            $newPaket = (int) round($newPaket);
            $isPaketPenutup = $newPaket === $state['sisa_paket'] && $state['closing_value'] >= 0;

            if ($newPaket === $state['paket']) {
                // Paket penutup yang nilainya selisih pembulatan dari sisa SO: koreksi ke sisa nilai SO
                $selisihPenutup = abs($state['closing_value'] - (float) $parent->subtotal);
                if ($isPaketPenutup && $selisihPenutup >= 0.5 && $selisihPenutup <= 5) {
                    $qtyChanges[$parent->id] = [
                        'kind' => 'koreksi',
                        'old' => (float) $parent->subtotal,
                        'new' => $state['closing_value'],
                        'subtotal' => $state['closing_value'],
                        'fields' => [
                            'quantity' => $newPaket,
                            'harga' => round($state['closing_value'] / $newPaket, 2),
                            'subtotal' => $state['closing_value'],
                        ],
                    ];
                    continue;
                }

                // Invoice lama menyimpan paket sebagai "1 × total semua paket"; samakan dengan jumlah paket sebenarnya
                if (abs((float) $parent->quantity - $newPaket) > 0.001) {
                    $paketNormalisasi[$parent->id] = [
                        'quantity' => $newPaket,
                        'harga' => round((float) $parent->subtotal / $newPaket, 2),
                    ];
                }
                continue;
            }

            if ($newPaket > $state['max']) {
                $qtyErrors[] = "{$parent->deskripsi}: qty paket {$newPaket} melebihi sisa paket di Sales Order ({$state['max']})";
                continue;
            }

            $nilaiPaket = round($state['so_value'] * $newPaket / $state['so_paket']);
            if ($isPaketPenutup && abs($state['closing_value'] - $nilaiPaket) <= 5) {
                $nilaiPaket = $state['closing_value'];
            }
            $qtyChanges[$parent->id] = [
                'kind' => 'bundle',
                'old' => $state['paket'],
                'new' => $newPaket,
                'subtotal' => $nilaiPaket,
                'fields' => [
                    'quantity' => $newPaket,
                    'harga' => round($nilaiPaket / $newPaket, 2),
                    'subtotal' => $nilaiPaket,
                ],
            ];

            foreach ($invoice->details->where('parent_detail_id', $parent->id) as $child) {
                $childQty = round($newPaket * $state['per_paket'][$child->produk_id], 2);
                $qtyChanges[$child->id] = [
                    'kind' => 'isi_bundle',
                    'old' => (float) $child->quantity,
                    'new' => $childQty,
                    'subtotal' => (float) $child->subtotal,
                    'fields' => ['quantity' => $childQty],
                ];
            }
        }

        // Validasi qty item biasa tidak melebihi sisa qty SO (qty di invoice lain dari SO yang sama tidak boleh terpakai dua kali)
        $regularChangeIds = collect($qtyChanges)->filter(fn($change) => $change['kind'] === 'produk')->keys()->all();
        if (!empty($regularChangeIds)) {
            $changedProdukIds = $invoice->details->whereIn('id', $regularChangeIds)->pluck('produk_id')->unique()->all();
            $availableQty = $this->getAvailableQtyForInvoice($invoice, $changedProdukIds);
            $remainingSubtotal = $this->getRemainingSubtotalForInvoice($invoice, $changedProdukIds);

            foreach ($changedProdukIds as $produkId) {
                $produkDetails = $invoice->details->filter(
                    fn($detail) => $this->isQtyEditableDetail($detail) && $detail->produk_id == $produkId
                );
                $totalQtyBaru = $produkDetails->sum(
                    fn($detail) => $qtyChanges[$detail->id]['new'] ?? (float) $detail->quantity
                );
                $totalQtyLama = (float) $produkDetails->sum('quantity');
                $tersedia = round($availableQty[$produkId] ?? 0, 2);

                // Menurunkan qty selalu boleh; menaikkan tidak boleh melebihi sisa qty SO
                if ($totalQtyBaru > $tersedia + 0.001 && $totalQtyBaru > $totalQtyLama + 0.001) {
                    $qtyErrors[] = "Produk {$produkDetails->first()->deskripsi}: qty {$totalQtyBaru} melebihi qty yang tersedia dari Sales Order ({$tersedia})";
                    continue;
                }

                // Qty = seluruh sisa SO: subtotal = sisa nilai SO (tanpa selisih pembulatan)
                $lineId = $produkDetails->count() === 1 ? $produkDetails->first()->id : null;
                if ($lineId && isset($qtyChanges[$lineId]) && abs($totalQtyBaru - $tersedia) < 0.001) {
                    $sisaNilai = $remainingSubtotal[$produkId] ?? -1;
                    if ($sisaNilai >= 0 && abs($sisaNilai - $qtyChanges[$lineId]['subtotal']) <= 5) {
                        $qtyChanges[$lineId]['subtotal'] = $sisaNilai;
                        $qtyChanges[$lineId]['fields']['subtotal'] = $sisaNilai;
                    }
                }
            }
        }

        if (!empty($qtyErrors)) {
            return redirect()->back()->withInput()
                ->with('error', 'Validasi gagal: ' . implode(', ', $qtyErrors));
        }

        // --- Hitung ulang total di server (tidak memakai angka dari browser) ---
        $oldSubtotal = (float) $invoice->subtotal;
        $oldDiskon = (float) $invoice->diskon_nominal;
        $oldPpn = (float) $invoice->ppn;
        $oldTotal = (float) $invoice->total;
        $ppnRate = $this->getInvoicePpnRate($invoice);

        $subtotal = empty($qtyChanges)
            ? $oldSubtotal
            : (float) $invoice->details->sum(fn($detail) => $qtyChanges[$detail->id]['subtotal'] ?? (float) $detail->subtotal);

        // Persen diskon tersimpan 2 desimal, jadi persen asli dihitung dari nominal agar tidak ada selisih pembulatan
        $diskonPersen = (float) ($request->diskon_persen ?? 0);
        $oldDiskonPersenPresisi = ($oldSubtotal > 0 && $oldDiskon > 0)
            ? ($oldDiskon / $oldSubtotal) * 100
            : (float) $invoice->diskon_persen;

        if (abs($subtotal - $oldSubtotal) < 0.01 && abs($diskonPersen - $oldDiskonPersenPresisi) < 0.0001) {
            $diskonNominal = $oldDiskon;
        } else {
            $diskonNominal = round($subtotal * $diskonPersen / 100);
        }

        // Invoice penutup (menghabiskan sisa SO): diskon & PPN = sisa SO
        $penutup = $this->getSoInvoiceRemainder((int) $invoice->sales_order_id, $invoice->id);
        $diskonNominal = $this->closingDiskon($penutup, $subtotal, $diskonPersen, $diskonNominal);

        $dpp = $subtotal - $diskonNominal;
        if ($oldPpn <= 0) {
            $ppn = 0;
        } elseif (abs($dpp - ($oldSubtotal - $oldDiskon)) < 0.01) {
            $ppn = $oldPpn;
        } else {
            $ppn = round($dpp * $ppnRate / 100);
        }
        $ppn = $this->closingPpn($penutup, $subtotal, $ppn);

        $ongkosKirim = (float) ($request->ongkos_kirim ?? 0);
        $total = round($dpp + $ppn + $ongkosKirim, 2);

        // Total baru tidak boleh lebih kecil dari yang sudah dibayar
        $reapplyUangMuka = $request->filled('gunakan_uang_muka') && $request->gunakan_uang_muka;
        $totalPembayaran = $invoice->totalDibayar();
        $kreditTerapkan = (float) ($invoice->kredit_terapkan ?? 0);
        $sudahDibayar = $totalPembayaran + $kreditTerapkan + ($reapplyUangMuka ? 0 : (float) $invoice->uang_muka_terapkan);

        if ($total < $sudahDibayar - 0.01) {
            return redirect()->back()->withInput()
                ->with('error', 'Total invoice baru (Rp ' . number_format($total, 0, ',', '.') . ') lebih kecil dari jumlah yang sudah dibayar (Rp ' . number_format($sudahDibayar, 0, ',', '.') . '). Kurangi pembayaran terlebih dahulu atau sesuaikan qty.');
        }

        $hadJournal = $invoice->journalEntries()->exists();

        DB::beginTransaction();

        try {
            // Update qty item yang berubah (item biasa, paket bundle, dan isi bundle)
            foreach ($qtyChanges as $detailId => $change) {
                InvoiceDetail::where('id', $detailId)->where('invoice_id', $invoice->id)->update($change['fields']);
            }

            // Paket lama "1 × total" disimpan sebagai jumlah paket sebenarnya (nilai tidak berubah)
            foreach ($paketNormalisasi as $detailId => $fields) {
                InvoiceDetail::where('id', $detailId)->where('invoice_id', $invoice->id)->update($fields);
            }

            // Update invoice (observer membangun ulang jurnal jika nilai berubah)
            $invoice->update([
                'tanggal' => $request->tanggal,
                'subtotal' => $subtotal,
                'diskon_persen' => $diskonPersen,
                'diskon_nominal' => $diskonNominal,
                'ppn' => $ppn,
                'ongkos_kirim' => $ongkosKirim,
                'total' => $total,
                'jatuh_tempo' => $request->jatuh_tempo,
                'status' => $request->status,
                'catatan' => $request->catatan,
                'syarat_ketentuan' => $request->syarat_ketentuan,
            ]);

            // Pastikan jurnal tetap ada dan seimbang; jika tidak, batalkan semua perubahan
            if ($hadJournal && $invoice->wasChanged(['subtotal', 'diskon_nominal', 'ppn', 'ongkos_kirim', 'total'])) {
                $this->assertInvoiceJournalValid($invoice);
            }

            // Handle aplikasi uang muka jika ada perubahan
            // Cek apakah user ingin menggunakan uang muka
            if ($request->filled('gunakan_uang_muka') && $request->gunakan_uang_muka) {
                // Jika sebelumnya sudah ada aplikasi uang muka, hapus dulu
                $existingApplications = UangMukaAplikasi::where('invoice_id', $invoice->id)->get();

                foreach ($existingApplications as $aplikasi) {
                    // Hapus jurnal terkait
                    \App\Models\JurnalUmum::where('ref_type', 'App\\Models\\UangMukaAplikasi')
                        ->where('ref_id', $aplikasi->id)
                        ->where('sumber', 'uang_muka_aplikasi')
                        ->delete();

                    // Hapus aplikasi
                    $aplikasi->delete();

                    // Update status uang muka
                    $uangMuka = $aplikasi->uangMukaPenjualan;
                    if ($uangMuka) {
                        $uangMuka->refresh();
                        $uangMuka->load('aplikasi');
                        $uangMuka->updateStatus();
                    }
                }

                // Reset uang_muka_terapkan
                $invoice->uang_muka_terapkan = 0;
                $invoice->save();

                // Aplikasikan uang muka baru
                if ($request->filled('uang_muka_terpilih') && !empty($request->uang_muka_terpilih)) {
                    $this->applySelectedAdvancePayments($invoice, $request->uang_muka_terpilih);
                } else {
                    $this->autoApplyAdvancePayment($invoice);
                }
            }

            // Sinkronkan sisa tagihan & status dengan total baru
            $invoice->refresh();
            $invoice->sisa_tagihan = (float) $invoice->total - (float) $invoice->uang_muka_terapkan;
            $totalTerbayar = $totalPembayaran + $kreditTerapkan + (float) $invoice->uang_muka_terapkan;
            if ($totalTerbayar > 0) {
                $invoice->status = $invoice->sisa_piutang <= 0.01 ? 'lunas' : 'sebagian';
            }
            $invoice->save();

            // Update sales order status if needed
            $this->updateSalesOrderStatus($invoice->sales_order_id);

            // Log activity
            $aktivitas = 'Memperbarui invoice: ' . $invoice->nomor;
            $detailLog = null;
            $loggedChanges = collect($qtyChanges)->filter(fn($change) => in_array($change['kind'], ['produk', 'bundle', 'koreksi']));
            if ($loggedChanges->isNotEmpty()) {
                $aktivitas .= ' (perubahan qty ' . $loggedChanges->count() . ' item)';
                $detailLog = 'Perubahan qty: ' . $loggedChanges->map(function ($change, $detailId) use ($invoice) {
                    $nama = optional($invoice->details->firstWhere('id', $detailId))->deskripsi ?? ('Item #' . $detailId);
                    if ($change['kind'] === 'koreksi') {
                        return "{$nama}: koreksi pembulatan nilai Rp " . number_format($change['old'], 0, ',', '.')
                            . ' → Rp ' . number_format($change['new'], 0, ',', '.');
                    }
                    $satuan = $change['kind'] === 'bundle' ? ' paket' : '';
                    return "{$nama}: " . (float) $change['old'] . ' → ' . (float) $change['new'] . $satuan;
                })->implode('; ') . ' | Total: ' . number_format($oldTotal, 0, ',', '.')
                    . ' → ' . number_format((float) $invoice->total, 0, ',', '.');
            }

            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aktivitas' => $aktivitas,
                'modul' => 'invoice',
                'data_id' => $invoice->id,
                'detail' => $detailLog,
            ]);

            DB::commit();

            return redirect()
                ->route('penjualan.invoice.show', $invoice->id)
                ->with('success', 'Invoice berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating invoice: ' . $e->getMessage() . "\n" . $e->getTraceAsString());

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat memperbarui invoice. ' .
                    (app()->environment('local', 'development') ? $e->getMessage() : ''));
        }
    }

    public function print(Invoice $invoice)
    {
        try {
            // Load all necessary relationships for the invoice
            $invoice->load([
                'customer',
                'salesOrder',
                'details.produk',
                'details.produk.satuan',
                'details.satuan',
                'pembayaranPiutang' // Changed 'pembayaran' to 'pembayaranPiutang'
            ]);

            // Get direktur utama using service
            $namaDirektur = DirekturUtamaService::getDirekturUtama();

            // Set paper size and orientation
            $pdf = PDF::loadView('penjualan.invoice.print', compact('invoice', 'namaDirektur'))
                ->setPaper('a4', 'portrait');

            // Stream the PDF with a sensible filename
            return $pdf->stream('Invoice-' . $invoice->nomor . '.pdf');
        } catch (\Exception $e) {
            Log::error('Error generating invoice PDF: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat mencetak invoice. Silakan coba lagi.');
        }
    }

    public function destroy(Invoice $invoice)
    {
        DB::beginTransaction();

        try {
            // First, handle uang muka applications if any
            $uangMukaAplikasi = UangMukaAplikasi::where('invoice_id', $invoice->id)->get();

            if ($uangMukaAplikasi->isNotEmpty()) {
                Log::info('Restoring advance payments for deleted invoice', [
                    'invoice_id' => $invoice->id,
                    'invoice_nomor' => $invoice->nomor,
                    'applications_count' => $uangMukaAplikasi->count()
                ]);

                foreach ($uangMukaAplikasi as $aplikasi) {
                    // Simpan data uang muka sebelum aplikasi dihapus
                    $uangMuka = $aplikasi->uangMukaPenjualan;
                    $restoredAmount = $aplikasi->jumlah_aplikasi;

                    if ($uangMuka) {
                        $oldStatus = $uangMuka->status;
                        $oldJumlahTersedia = $uangMuka->jumlah_tersedia;

                        // Hapus jurnal entry untuk aplikasi uang muka
                        JurnalUmum::where('ref_type', 'App\\Models\\UangMukaAplikasi')
                            ->where('ref_id', $aplikasi->id)
                            ->where('sumber', 'uang_muka_aplikasi')
                            ->delete();

                        // Hapus record aplikasi DULU
                        $aplikasi->delete();

                        // SETELAH aplikasi dihapus, baru refresh dan update status
                        $uangMuka->refresh(); // Refresh model dari database
                        $uangMuka->load('aplikasi'); // Load relasi aplikasi yang terbaru
                        $uangMuka->updateStatus(); // Recalculate status dan jumlah_tersedia

                        Log::info('Advance payment status updated after invoice deletion', [
                            'uang_muka_id' => $uangMuka->id,
                            'uang_muka_nomor' => $uangMuka->nomor,
                            'old_status' => $oldStatus,
                            'new_status' => $uangMuka->status,
                            'old_jumlah_tersedia' => $oldJumlahTersedia,
                            'new_jumlah_tersedia' => $uangMuka->jumlah_tersedia,
                            'restored_amount' => $restoredAmount
                        ]);
                    } else {
                        // Jika uang muka tidak ditemukan, tetap hapus jurnal dan aplikasi
                        JurnalUmum::where('ref_type', 'App\\Models\\UangMukaAplikasi')
                            ->where('ref_id', $aplikasi->id)
                            ->where('sumber', 'uang_muka_aplikasi')
                            ->delete();

                        $aplikasi->delete();
                    }
                }

                // Reset uang_muka_terapkan field pada invoice yang akan dihapus
                $invoice->uang_muka_terapkan = 0;
                $invoice->save();
            }

            // Delete associated details
            InvoiceDetail::where('invoice_id', $invoice->id)->delete();

            // Log the deletion
            LogAktivitas::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Menghapus invoice: ' . $invoice->nomor,
                'modul' => 'invoice',
                'data_id' => $invoice->id,
            ]);

            // Delete the invoice
            $invoice->delete();

            // Update sales order status
            $this->updateSalesOrderStatus($invoice->sales_order_id);

            DB::commit();

            return redirect()
                ->route('penjualan.invoice.index')
                ->with('success', 'Invoice berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting invoice: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'Terjadi kesalahan saat menghapus invoice.');
        }
    }

    /**
     * Generate invoice from sales order
     */
    public function generateFromSalesOrder(SalesOrder $salesOrder)
    {
        // Hitung total invoice yang sudah ada untuk sales order ini
        $totalInvoiced = Invoice::where('sales_order_id', $salesOrder->id)->sum('total');

        // Hitung sisa yang belum di-invoice
        $sisaInvoice = $salesOrder->total - $totalInvoiced;

        // Check if sales order is already fully invoiced
        if ($sisaInvoice <= 0) {
            return redirect()
                ->back()
                ->with('info', 'Sales Order ini sudah ter-invoice penuh, tidak ada sisa yang perlu dibuatkan invoice. Total SO: Rp ' . number_format($salesOrder->total, 0, ',', '.') . ', Total Invoice: Rp ' . number_format($totalInvoiced, 0, ',', '.'));
        }

        // Generate invoice number
        $nomor = $this->generateNewInvoiceNumber();

        // Hitung tanggal jatuh tempo berdasarkan terms pembayaran dari sales order
        $jatuhTempo = now()->format('Y-m-d');
        if ($salesOrder->terms_pembayaran_hari) {
            $jatuhTempo = now()->addDays($salesOrder->terms_pembayaran_hari)->format('Y-m-d');
        }

        // Get bank accounts for invoice
        $bankAccounts = get_bank_accounts_for_invoice();
        $primaryBank = get_primary_bank_account();

        return view('penjualan.invoice.create', [
            'nomor' => $nomor,
            'salesOrders' => [$salesOrder],
            'preselectedSalesOrder' => $salesOrder->id,
            'jatuhTempo' => $jatuhTempo,
            'termsPembayaran' => $salesOrder->terms_pembayaran,
            'bankAccounts' => $bankAccounts,
            'primaryBank' => $primaryBank,
            'invoiceInfo' => [
                'total_sales_order' => $salesOrder->total,
                'total_invoiced' => $totalInvoiced,
                'sisa_invoice' => $sisaInvoice
            ]
        ]);
    }

    /**
     * Update the status of a sales order based on its invoices
     */
    private function updateSalesOrderStatus($salesOrderId)
    {
        $salesOrder = SalesOrder::findOrFail($salesOrderId);

        // Get the total amount invoiced
        $totalInvoiced = Invoice::where('sales_order_id', $salesOrderId)->sum('total');

        // Get the total amount from sales order
        $totalSalesOrder = $salesOrder->total;

        // Use proper rounding to handle floating point precision issues
        $totalSalesOrderRounded = round($totalSalesOrder, 2);
        $totalInvoicedRounded = round($totalInvoiced, 2);

        // Check if sales order has been invoiced fully or partially
        if ($totalInvoicedRounded >= $totalSalesOrderRounded) {
            // Sales order is fully invoiced
            $salesOrder->status_invoice = 'fully_invoiced';
        } elseif ($totalInvoicedRounded > 0) {
            // Partially invoiced
            $salesOrder->status_invoice = 'partially_invoiced';
        } else {
            // No invoice created yet
            $salesOrder->status_invoice = 'not_invoiced';
        }

        // Update status pembayaran berdasarkan total pembayaran dari semua invoice
        $totalPembayaran = Invoice::with(['pembayaranDetails', 'pembayaranTanpaRincian'])
            ->where('sales_order_id', $salesOrderId)
            ->get()
            ->sum(fn($invoice) => $invoice->totalDibayar());

        // Hitung total uang muka yang sudah diaplikasikan
        $totalUangMukaTerapkan = \App\Models\UangMukaAplikasi::whereHas('invoice', function ($query) use ($salesOrderId) {
            $query->where('sales_order_id', $salesOrderId);
        })->sum('jumlah_aplikasi');

        // Hitung total kredit yang sudah diaplikasikan
        $totalKreditTerapkan = Invoice::where('sales_order_id', $salesOrderId)->sum('kredit_terapkan') ?? 0;

        // Total yang sudah dibayar (pembayaran + uang muka + kredit)
        $totalTerbayar = $totalPembayaran + $totalUangMukaTerapkan + $totalKreditTerapkan;
        $totalTerbayarRounded = round($totalTerbayar, 2);

        // Update status pembayaran
        // Sales order can only be "lunas" if it's fully invoiced AND all invoices are paid
        // Use tolerance for floating point comparison
        $isFullyInvoiced = ($totalInvoicedRounded >= $totalSalesOrderRounded - 0.001);
        $isFullyPaid = ($totalTerbayarRounded >= $totalInvoicedRounded - 0.001);

        if ($isFullyInvoiced && $isFullyPaid) {
            $salesOrder->status_pembayaran = 'lunas';
        } elseif ($totalTerbayarRounded > 0) {
            $salesOrder->status_pembayaran = 'sebagian';
        } else {
            $salesOrder->status_pembayaran = 'belum_bayar';
        }

        // Log status before save
        Log::info('About to save sales order status', [
            'sales_order_id' => $salesOrderId,
            'new_status_pembayaran' => $salesOrder->status_pembayaran,
            'new_status_invoice' => $salesOrder->status_invoice,
            'is_dirty' => $salesOrder->isDirty(),
            'dirty_attributes' => $salesOrder->getDirty()
        ]);

        $salesOrder->save();

        // Log untuk debugging
        Log::info('Sales Order Status Updated', [
            'sales_order_id' => $salesOrderId,
            'total_sales_order' => $totalSalesOrder,
            'total_invoiced' => $totalInvoiced,
            'total_pembayaran' => $totalPembayaran,
            'total_uang_muka' => $totalUangMukaTerapkan,
            'total_kredit' => $totalKreditTerapkan,
            'total_terbayar' => $totalTerbayar,
            'total_sales_order_rounded' => $totalSalesOrderRounded,
            'total_invoiced_rounded' => $totalInvoicedRounded,
            'total_terbayar_rounded' => $totalTerbayarRounded,
            'is_fully_invoiced' => $isFullyInvoiced,
            'is_fully_paid' => $isFullyPaid,
            'calculation_result' => [
                'should_be_lunas' => $isFullyInvoiced && $isFullyPaid,
                'should_be_sebagian' => $totalTerbayarRounded > 0 && !($isFullyInvoiced && $isFullyPaid),
                'should_be_belum_bayar' => $totalTerbayarRounded <= 0
            ],
            'status_invoice' => $salesOrder->status_invoice,
            'status_pembayaran' => $salesOrder->status_pembayaran,
            'status_before_update' => [
                'status_invoice' => $salesOrder->getOriginal('status_invoice'),
                'status_pembayaran' => $salesOrder->getOriginal('status_pembayaran')
            ]
        ]);

        return $salesOrder;
    }
    public function printTemplate($id)
    {
        try {
            // Load invoice with its relationships
            $invoice = Invoice::with([
                'salesOrder',
                'customer',
                'user',
                'details.produk.satuan',
                'details.satuan',
            ])->findOrFail($id);

            // Filter out bundle children so they don't appear in the PDF
            $filteredDetails = $invoice->details->filter(function ($detail) {
                return !($detail->is_bundle_item && $detail->parent_detail_id);
            });
            $invoice->setRelation('details', $filteredDetails);

            // Get direktur utama using service
            $namaDirektur = DirekturUtamaService::getDirekturUtama();

            // Get DP amount from request (optional, for temporary DP display only)
            $dpAmount = request('dp_amount', 0);
            
            // Get bank accounts for payment information
            $bankId = request('bank_id');
            $selectedBank = null;
            if ($bankId) {
                $selectedBank = \App\Models\RekeningBank::find($bankId);
            }
            $bankAccounts = get_bank_accounts_for_invoice();
            $primaryBank = get_primary_bank_account();

            // Use PDF template service - Menggunakan template asli
            $pdfService = new \App\Services\PDFInvoiceTamplate();
            $pdf = $pdfService->fillInvoiceTemplate($invoice, $namaDirektur, $dpAmount, $selectedBank ? collect([$selectedBank]) : $bankAccounts, $selectedBank ?: $primaryBank);



            // Output PDF
            $filename = 'Invoice-' . $invoice->nomor . '.pdf';

            // Log aktivitas
            $this->logUserAktivitas(
                'print invoice template',
                'invoice',
                $invoice->id,
                'Print invoice menggunakan Sinar Surya FPDI template' . ($dpAmount > 0 ? ' dengan DP Rp ' . number_format($dpAmount, 0, ',', '.') : '')
            );

            return $pdf->Output($filename, 'I'); // 'I' for inline display, 'D' for download

        } catch (\Exception $e) {
            Log::error('Error printing invoice template: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal mencetak invoice: ' . $e->getMessage());
        }
    }

    public function printTemplateNonPpn($id)
    {
        try {
            // Load invoice with its relationships
            $invoice = Invoice::with([
                'salesOrder',
                'customer',
                'user',
                'details.produk.satuan',
                'details.satuan',
            ])->findOrFail($id);

            // Filter out bundle children so they don't appear in the PDF
            $filteredDetails = $invoice->details->filter(function ($detail) {
                return !($detail->is_bundle_item && $detail->parent_detail_id);
            });
            $invoice->setRelation('details', $filteredDetails);

            // Get direktur utama using service
            $namaDirektur = DirekturUtamaService::getDirekturUtama();

            // Get bank accounts for payment information
            $bankId = request('bank_id');
            $selectedBank = null;
            if ($bankId) {
                $selectedBank = \App\Models\RekeningBank::find($bankId);
            }
            $bankAccounts = get_bank_accounts_for_invoice();
            $primaryBank = get_primary_bank_account();

            // Get DP amount from request (optional, for temporary DP display only)
            $dpAmount = request('dp_amount', 0);

            // Use PDF template service untuk Non PPN
            $pdfService = new \App\Services\PDFInvoiceNonPpnTemplate();
            $pdf = $pdfService->fillInvoiceTemplate($invoice, $namaDirektur, $dpAmount, $selectedBank ? collect([$selectedBank]) : $bankAccounts, $selectedBank ?: $primaryBank);

            // Output PDF
            $filename = 'Invoice-Non-PPN-' . $invoice->nomor . '.pdf';

            // Log aktivitas
            $this->logUserAktivitas(
                'print invoice template non ppn',
                'invoice',
                $invoice->id,
                'Print invoice menggunakan template Non PPN' . ($dpAmount > 0 ? ' dengan DP Rp ' . number_format($dpAmount, 0, ',', '.') : '')
            );

            return $pdf->Output($filename, 'I'); // 'I' for inline display, 'D' for download

        } catch (\Exception $e) {
            Log::error('Error printing invoice template non ppn: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal mencetak invoice non PPN: ' . $e->getMessage());
        }
    }

    /**
     * Export invoice to PDF with template selection
     */
    public function exportPdf($id, Request $request)
    {
        try {
            // Load invoice dengan relasi yang diperlukan
            $invoice = Invoice::with([
                'salesOrder',
                'customer',
                'user',
                'details.produk.satuan',
                'details.satuan',
                'pembayaranPiutang'
            ])->findOrFail($id);

            // Filter out bundle children so they don't appear in the PDF
            $filteredDetails = $invoice->details->filter(function ($detail) {
                return !($detail->is_bundle_item && $detail->parent_detail_id);
            });
            $invoice->setRelation('details', $filteredDetails);

            $direkturUtama = $this->getDirekturUtama();

            // Template configuration
            $templates = [
                'sinar-surya' => [
                    'name' => 'PT Sinar Surya Semestaraya',
                    'use_fpdi_template' => true, // Flag untuk menggunakan FPDI template
                    'service' => \App\Services\PDFInvoiceSinarSuryaTemplate::class,
                    'view' => 'penjualan.invoice.pdf.sinar-surya',
                    'logo' => public_path('img/logo-sinar-surya.png'),
                    'direktur_nama' => $direkturUtama
                ],
                'atsaka' => [
                    'name' => 'PT Indo Atsaka Industri',
                    'view' => 'penjualan.invoice.pdf.atsaka',
                    'logo' => public_path('img/PTIndoatsakaindustri-2.jpeg'),
                    'direktur_nama' => $direkturUtama
                ],
                'hidayah' => [
                    'name' => 'PT Hidayah Cahaya Berkah',
                    'view' => 'penjualan.invoice.pdf.hidayah',
                    'logo' => public_path('img/LogoHCB-0.jpeg'),
                    'direktur_nama' => $direkturUtama
                ]
            ];

            // Get template from request, default to sinar-surya
            $template = $request->get('template', 'sinar-surya');

            // Validate template
            if (!array_key_exists($template, $templates)) {
                $template = 'sinar-surya';
            }

            $templateConfig = $templates[$template];

            // Get bank accounts for template
            $bankAccounts = get_bank_accounts_for_invoice();
            $primaryBank = get_primary_bank_account();

            // Get DP amount from request (optional, for temporary DP display only)
            $dpAmount = request('dp_amount', 0);

            // Check if this template uses FPDI service (new template system)
            if (isset($templateConfig['use_fpdi_template']) && $templateConfig['use_fpdi_template']) {
                // Use FPDI template service for Sinar Surya
                $serviceClass = $templateConfig['service'];
                $pdfService = new $serviceClass();

                // For Sinar Surya template, pass invoice, director name, and DP amount
                $pdf = $pdfService->fillInvoiceTemplate($invoice, $templateConfig['direktur_nama'], $dpAmount);

                $filename = 'Invoice-' . $invoice->nomor . '-' . $templateConfig['name'] . '.pdf';

                // Log aktivitas
                $this->logUserAktivitas(
                    'export invoice pdf',
                    'invoice',
                    $invoice->id,
                    'Export invoice ke PDF menggunakan FPDI template: ' . $templateConfig['name'] . ($dpAmount > 0 ? ' dengan DP Rp ' . number_format($dpAmount, 0, ',', '.') : '')
                );

                return $pdf->Output($filename, 'I'); // 'I' for inline display
            }

            // Legacy template system (for other templates)
            // Convert logo to base64 untuk menghindari masalah path
            $logoBase64 = '';
            if (file_exists($templateConfig['logo'])) {
                $logoData = file_get_contents($templateConfig['logo']);
                $logoBase64 = 'data:image/png;base64,' . base64_encode($logoData);
            }

            // Prepare data untuk view
            $data = [
                'invoice' => $invoice,
                'template' => $templateConfig,
                'logoBase64' => $logoBase64,
                'bankAccounts' => $bankAccounts,
                'primaryBank' => $primaryBank,
                'dpAmount' => $dpAmount, // Pass DP amount to view
                'currentDate' => now()->format('d F Y'),
                'currentTime' => now()->format('H:i:s')
            ];

            // Generate PDF dengan pengaturan optimal
            $pdf = Pdf::loadView($templateConfig['view'], $data);

            // Set custom paper size (165x212mm)
            $pdf->setPaper([0, 0, 467.72, 600.945], 'portrait'); // 165x212mm dalam points

            // Optimasi PDF untuk performa
            $pdf->setOptions([
                'dpi' => 96,
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isJavascriptEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'fontSubsetting' => true,
                'tempDir' => sys_get_temp_dir(),
                'chroot' => public_path(),
                'logOutputFile' => storage_path('logs/dompdf.log'),
                'defaultMediaType' => 'print',
                'isFontSubsettingEnabled' => true,
            ]);

            // Set memory limit dan execution time untuk PDF besar
            ini_set('memory_limit', '512M');
            ini_set('max_execution_time', 300);

            $filename = 'Invoice-' . $invoice->nomor . '-' . $templateConfig['name'] . '.pdf';

            // Log aktivitas
            $this->logUserAktivitas(
                'export invoice pdf',
                'invoice',
                $invoice->id,
                'Export invoice ke PDF menggunakan template: ' . $templateConfig['name']
            );

            return $pdf->stream($filename);
        } catch (\Exception $e) {
            Log::error('Error exporting invoice PDF: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal mengexport invoice ke PDF: ' . $e->getMessage());
        }
    }

    /**
     * Otomatis aplikasikan uang muka yang tersedia untuk customer
     */
    private function autoApplyAdvancePayment($invoice)
    {
        // Cari uang muka yang tersedia untuk customer ini
        $availableAdvances = UangMukaPenjualan::byCustomer($invoice->customer_id)
            ->available()
            ->orderBy('tanggal', 'asc')
            ->get();

        if ($availableAdvances->isEmpty()) {
            return; // Tidak ada uang muka tersedia
        }

        $remainingInvoiceAmount = $invoice->total;
        $totalAdvanceApplied = 0;

        foreach ($availableAdvances as $advance) {
            if ($remainingInvoiceAmount <= 0) {
                break; // Invoice sudah fully covered
            }

            $amountToApply = min($advance->jumlah_tersedia, $remainingInvoiceAmount);

            if ($amountToApply > 0) {
                $aplikasi = UangMukaAplikasi::create([
                    'uang_muka_penjualan_id' => $advance->id,
                    'invoice_id' => $invoice->id,
                    'jumlah_aplikasi' => $amountToApply,
                    'tanggal_aplikasi' => today(),
                    'keterangan' => 'Auto aplikasi uang muka ke invoice ' . $invoice->nomor
                ]);

                // Update uang muka
                $advance->updateStatus();

                $totalAdvanceApplied += $amountToApply;
                $remainingInvoiceAmount -= $amountToApply;

                // Buat jurnal entry untuk aplikasi
                $this->createApplicationJournalEntry($aplikasi);
            }
        }

        // Update invoice
        if ($totalAdvanceApplied > 0) {
            $invoice->uang_muka_terapkan = $totalAdvanceApplied;

            // Formula: Subtotal + PPN - Uang Muka = Total - Uang Muka
            $invoice->sisa_tagihan = $invoice->total - $totalAdvanceApplied;

            // Update status invoice jika fully covered
            if ($invoice->sisa_tagihan <= 0) {
                $invoice->status = 'lunas';
            } elseif ($totalAdvanceApplied > 0) {
                $invoice->status = 'sebagian';
            }

            $invoice->save();
        }
    }

    /**
     * Aplikasikan uang muka yang dipilih user
     */
    private function applySelectedAdvancePayments($invoice, $selectedAdvanceIds)
    {
        // Validate dan ambil uang muka yang dipilih
        $selectedAdvances = UangMukaPenjualan::whereIn('id', $selectedAdvanceIds)
            ->where('customer_id', $invoice->customer_id)
            ->available()
            ->orderBy('tanggal', 'asc')
            ->get();

        if ($selectedAdvances->isEmpty()) {
            return; // Tidak ada uang muka yang valid
        }

        $remainingInvoiceAmount = $invoice->total;
        $totalAdvanceApplied = 0;

        foreach ($selectedAdvances as $advance) {
            if ($remainingInvoiceAmount <= 0) {
                break; // Invoice sudah fully covered
            }

            $amountToApply = min($advance->jumlah_tersedia, $remainingInvoiceAmount);

            if ($amountToApply > 0) {
                $aplikasi = UangMukaAplikasi::create([
                    'uang_muka_penjualan_id' => $advance->id,
                    'invoice_id' => $invoice->id,
                    'jumlah_aplikasi' => $amountToApply,
                    'tanggal_aplikasi' => today(),
                    'keterangan' => 'Aplikasi uang muka ke invoice ' . $invoice->nomor . ' (dipilih user)'
                ]);

                // Update uang muka
                $advance->updateStatus();

                $totalAdvanceApplied += $amountToApply;
                $remainingInvoiceAmount -= $amountToApply;

                // Buat jurnal entry untuk aplikasi
                $this->createApplicationJournalEntry($aplikasi);
            }
        }

        // Update invoice
        if ($totalAdvanceApplied > 0) {
            $invoice->uang_muka_terapkan = $totalAdvanceApplied;

            // Formula: Subtotal + PPN - Uang Muka = Total - Uang Muka
            $invoice->sisa_tagihan = $invoice->total - $totalAdvanceApplied;

            // Update status invoice jika fully covered
            if ($invoice->sisa_tagihan <= 0) {
                $invoice->status = 'lunas';
            } elseif ($totalAdvanceApplied > 0) {
                $invoice->status = 'sebagian';
            }

            $invoice->save();
        }
    }

    /**
     * Buat jurnal entry untuk aplikasi uang muka ke invoice
     */
    private function createApplicationJournalEntry($aplikasi)
    {
        // Cek apakah jurnal sudah ada untuk aplikasi ini
        $existingJournal = \App\Models\JurnalUmum::where('ref_type', 'App\\Models\\UangMukaAplikasi')
            ->where('ref_id', $aplikasi->id)
            ->where('sumber', 'uang_muka_aplikasi')
            ->exists();

        if ($existingJournal) {
            // Jurnal sudah ada, skip untuk menghindari duplikasi
            return;
        }

        $akunUangMukaPenjualanId = AccountingConfiguration::getAccountId('uang_muka_penjualan', 'hutang_uang_muka_penjualan');
        $akunUangMukaPenjualan = $akunUangMukaPenjualanId ? \App\Models\AkunAkuntansi::find($akunUangMukaPenjualanId) : null;

        $akunPiutangId = AccountingConfiguration::getAccountId('penjualan', 'piutang_usaha');
        $akunPiutang = $akunPiutangId ? \App\Models\AkunAkuntansi::find($akunPiutangId) : null;

        if (!$akunUangMukaPenjualan) {
            throw new \Exception('Akun Hutang Uang Muka Penjualan tidak ditemukan. Silakan konfigurasi akun di menu Konfigurasi Akuntansi atau hubungi administrator.');
        }

        if (!$akunPiutang) {
            throw new \Exception('Akun Piutang Usaha tidak ditemukan. Silakan konfigurasi akun di menu Konfigurasi Akuntansi atau hubungi administrator.');
        }

        // Buat jurnal debit hutang uang muka
        \App\Models\JurnalUmum::create([
            'tanggal' => $aplikasi->tanggal_aplikasi,
            'no_referensi' => 'APP-' . $aplikasi->uangMukaPenjualan->nomor . '-' . $aplikasi->invoice->nomor,
            'akun_id' => $akunUangMukaPenjualan->id,
            'debit' => $aplikasi->jumlah_aplikasi,
            'kredit' => 0,
            'keterangan' => 'Aplikasi uang muka ke invoice: ' . $aplikasi->invoice->nomor,
            'jenis_jurnal' => 'umum',
            'sumber' => 'uang_muka_aplikasi',
            'ref_type' => 'App\Models\UangMukaAplikasi',
            'ref_id' => $aplikasi->id,
            'user_id' => Auth::id(),
            'is_posted' => true, // Aplikasi uang muka tidak mempengaruhi saldo kas/bank
            'posted_at' => now(),
            'posted_by' => Auth::id()
        ]);

        // Buat jurnal kredit piutang usaha
        \App\Models\JurnalUmum::create([
            'tanggal' => $aplikasi->tanggal_aplikasi,
            'no_referensi' => 'APP-' . $aplikasi->uangMukaPenjualan->nomor . '-' . $aplikasi->invoice->nomor,
            'akun_id' => $akunPiutang->id,
            'debit' => 0,
            'kredit' => $aplikasi->jumlah_aplikasi,
            'keterangan' => 'Pengurangan piutang karena aplikasi uang muka',
            'jenis_jurnal' => 'umum',
            'sumber' => 'uang_muka_aplikasi',
            'ref_type' => 'App\Models\UangMukaAplikasi',
            'ref_id' => $aplikasi->id,
            'user_id' => Auth::id(),
            'is_posted' => true, // Jurnal otomatis langsung diposting
            'posted_at' => now(),
            'posted_by' => Auth::id()
        ]);
    }

    /**
     * Get available advance payments for a customer
     */
    public function getCustomerAdvancePayments($customerId)
    {
        try {
            $uangMuka = UangMukaPenjualan::byCustomer($customerId)
                ->available()
                ->with('customer')
                ->orderBy('tanggal', 'asc')
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'nomor' => $item->nomor,
                        'tanggal' => isset($item->tanggal) && $item->tanggal ? $item->tanggal->format('d/m/Y') : '',
                        'jumlah' => (float) $item->jumlah,
                        'jumlah_tersedia' => (float) $item->jumlah_tersedia,
                        'jumlah_formatted' => 'Rp ' . number_format((float) $item->jumlah, 0, ',', '.'),
                        'jumlah_tersedia_formatted' => 'Rp ' . number_format((float) $item->jumlah_tersedia, 0, ',', '.'),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $uangMuka
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data uang muka customer',
                'error' => app()->environment('local') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Qty item hanya boleh diubah untuk produk biasa (bukan bundle / isi bundle)
     */
    private function isQtyEditableDetail(InvoiceDetail $detail): bool
    {
        return !empty($detail->produk_id)
            && ($detail->item_type ?? 'produk') !== 'bundle'
            && !$detail->is_bundle_item
            && empty($detail->bundle_id)
            && empty($detail->parent_detail_id);
    }

    /**
     * Sisa nilai SO untuk "invoice penutup" (invoice yang menghabiskan sisa SO).
     * Invoice penutup memakai sisa diskon & PPN SO agar total semua invoice tepat sama dengan SO.
     */
    private function getSoInvoiceRemainder(int $salesOrderId, ?int $excludeInvoiceId = null): ?array
    {
        $so = SalesOrder::find($salesOrderId);
        if (!$so) {
            return null;
        }

        $others = Invoice::where('sales_order_id', $salesOrderId)
            ->when($excludeInvoiceId, fn($query) => $query->where('id', '!=', $excludeInvoiceId));

        $soSubtotal = (float) $so->subtotal;
        $soDiskon = (float) $so->diskon_nominal;
        // PPN nominal SO = total - DPP - ongkos kirim
        $soPpn = max(0, round((float) $so->total - ($soSubtotal - $soDiskon) - (float) $so->ongkos_kirim, 2));

        return [
            'so_subtotal' => $soSubtotal,
            'so_diskon_persen' => ($soSubtotal > 0 && $soDiskon > 0) ? ($soDiskon / $soSubtotal) * 100 : (float) $so->diskon_persen,
            'others_subtotal' => (float) (clone $others)->sum('subtotal'),
            'sisa_diskon' => round($soDiskon - (float) (clone $others)->sum('diskon_nominal'), 2),
            'sisa_ppn' => round($soPpn - (float) (clone $others)->sum('ppn'), 2),
        ];
    }

    private function isInvoicePenutup(?array $remainder, float $subtotal): bool
    {
        return $remainder !== null
            && abs($remainder['others_subtotal'] + $subtotal - $remainder['so_subtotal']) < 0.5;
    }

    /**
     * Diskon invoice penutup = sisa diskon SO, hanya jika persen diskon sama dengan SO
     * dan selisihnya sebatas pembulatan (maks Rp 5).
     */
    private function closingDiskon(?array $remainder, float $subtotal, float $diskonPersen, float $diskonNominal): float
    {
        if (
            $this->isInvoicePenutup($remainder, $subtotal)
            && abs($diskonPersen - $remainder['so_diskon_persen']) < 0.01
            && $remainder['sisa_diskon'] >= 0
            && abs($remainder['sisa_diskon'] - $diskonNominal) <= 5
        ) {
            return $remainder['sisa_diskon'];
        }

        return $diskonNominal;
    }

    /**
     * PPN invoice penutup = sisa PPN SO, jika selisihnya sebatas pembulatan (maks Rp 5).
     */
    private function closingPpn(?array $remainder, float $subtotal, float $ppn): float
    {
        if (
            $ppn > 0
            && $this->isInvoicePenutup($remainder, $subtotal)
            && $remainder['sisa_ppn'] >= 0
            && abs($remainder['sisa_ppn'] - $ppn) <= 5
        ) {
            return $remainder['sisa_ppn'];
        }

        return $ppn;
    }

    /**
     * Sisa nilai (subtotal) SO per produk biasa yang belum di-invoice invoice lain
     */
    private function getRemainingSubtotalForInvoice(Invoice $invoice, array $produkIds): array
    {
        if (empty($produkIds)) {
            return [];
        }

        $soSubtotal = SalesOrderDetail::where('sales_order_id', $invoice->sales_order_id)
            ->whereIn('produk_id', $produkIds)
            ->where('is_bundle_item', 0)
            ->whereNull('bundle_id')
            ->groupBy('produk_id')
            ->selectRaw('produk_id, SUM(subtotal) as nilai')
            ->pluck('nilai', 'produk_id');

        $otherSubtotal = InvoiceDetail::join('invoice', 'invoice.id', '=', 'invoice_detail.invoice_id')
            ->where('invoice.sales_order_id', $invoice->sales_order_id)
            ->where('invoice.id', '!=', $invoice->id)
            ->whereIn('invoice_detail.produk_id', $produkIds)
            ->where('invoice_detail.is_bundle_item', 0)
            ->whereNull('invoice_detail.bundle_id')
            ->groupBy('invoice_detail.produk_id')
            ->selectRaw('invoice_detail.produk_id, SUM(invoice_detail.subtotal) as nilai')
            ->pluck('nilai', 'produk_id');

        $remaining = [];
        foreach ($produkIds as $produkId) {
            $remaining[$produkId] = round((float) ($soSubtotal[$produkId] ?? 0) - (float) ($otherSubtotal[$produkId] ?? 0), 2);
        }

        return $remaining;
    }

    /**
     * Baris induk paket bundle di invoice
     */
    private function isBundleParentDetail(InvoiceDetail $detail): bool
    {
        return $detail->item_type === 'bundle' && !empty($detail->bundle_id) && !$detail->is_bundle_item;
    }

    /**
     * Hitung jumlah paket dari qty isi bundle berdasarkan definisi bundle (qty per paket).
     * null jika rasio antar isi tidak konsisten / bukan bilangan bulat.
     */
    private function countPaket(array $qtyByProduk, array $perPaket): ?int
    {
        $paket = null;
        foreach ($qtyByProduk as $produkId => $qty) {
            $qtyPerPaket = (float) ($perPaket[$produkId] ?? 0);
            if ($qtyPerPaket <= 0) {
                return null;
            }

            $ratio = (float) $qty / $qtyPerPaket;
            if ($paket !== null && abs($ratio - $paket) > 0.001) {
                return null;
            }
            $paket = $paket ?? $ratio;
        }

        if ($paket === null || $paket < 0.999 || abs($paket - round($paket)) > 0.001) {
            return null;
        }

        return (int) round($paket);
    }

    /**
     * Info bundle di SO: jumlah paket, qty isi, nilai bundle, dan qty isi per paket (definisi bundle).
     * SO hanya menyimpan isi bundle (tanpa baris induk), jadi jumlah paket diturunkan dari definisi bundle.
     */
    private function getBundlePackageInfo(int $salesOrderId, int $bundleId): ?array
    {
        $soChildren = SalesOrderDetail::where('sales_order_id', $salesOrderId)
            ->where('bundle_id', $bundleId)
            ->where('is_bundle_item', 1)
            ->get(['produk_id', 'quantity', 'subtotal']);

        if ($soChildren->isEmpty()) {
            return null;
        }

        $perPaket = \App\Models\ProductBundleItem::where('bundle_id', $bundleId)
            ->groupBy('produk_id')
            ->selectRaw('produk_id, SUM(quantity) as qty')
            ->pluck('qty', 'produk_id')
            ->map(fn($qty) => (float) $qty)
            ->all();

        $soQty = $soChildren->groupBy('produk_id')->map(fn($rows) => (float) $rows->sum('quantity'))->all();
        $soPaket = $this->countPaket($soQty, $perPaket);

        if ($soPaket === null) {
            return null;
        }

        return [
            'so_paket' => $soPaket,
            'so_qty' => $soQty,
            'so_value' => (float) $soChildren->sum('subtotal'),
            'per_paket' => $perPaket,
        ];
    }

    /**
     * Kondisi paket bundle di invoice: jumlah paket saat ini dan batas maksimal
     * (sisa paket SO setelah dikurangi paket di invoice lain dari SO yang sama).
     * null jika bundle tidak bisa diedit (definisi tidak valid / isi tidak konsisten).
     */
    private function getInvoiceBundleState(Invoice $invoice, InvoiceDetail $parent): ?array
    {
        $info = $this->getBundlePackageInfo((int) $invoice->sales_order_id, (int) $parent->bundle_id);
        if (!$info) {
            return null;
        }

        $children = $invoice->details->where('parent_detail_id', $parent->id);
        if ($children->isEmpty()) {
            return null;
        }

        $paket = $this->countPaket(
            $children->groupBy('produk_id')->map(fn($rows) => (float) $rows->sum('quantity'))->all(),
            $info['per_paket']
        );
        if ($paket === null) {
            return null;
        }

        $otherQty = InvoiceDetail::join('invoice', 'invoice.id', '=', 'invoice_detail.invoice_id')
            ->where('invoice.sales_order_id', $invoice->sales_order_id)
            ->where('invoice.id', '!=', $invoice->id)
            ->where('invoice_detail.bundle_id', $parent->bundle_id)
            ->where('invoice_detail.is_bundle_item', 1)
            ->groupBy('invoice_detail.produk_id')
            ->selectRaw('invoice_detail.produk_id, SUM(invoice_detail.quantity) as qty')
            ->pluck('qty', 'produk_id');

        $sisaPaket = null;
        foreach ($info['so_qty'] as $produkId => $soQty) {
            $sisa = ($soQty - (float) ($otherQty[$produkId] ?? 0)) / $info['per_paket'][$produkId];
            $sisaPaket = $sisaPaket === null ? $sisa : min($sisaPaket, $sisa);
        }

        // Nilai bundle di invoice lain dari SO yang sama (untuk nilai paket penutup = sisa nilai SO)
        $otherBundleValue = (float) InvoiceDetail::join('invoice', 'invoice.id', '=', 'invoice_detail.invoice_id')
            ->where('invoice.sales_order_id', $invoice->sales_order_id)
            ->where('invoice.id', '!=', $invoice->id)
            ->where('invoice_detail.bundle_id', $parent->bundle_id)
            ->where('invoice_detail.item_type', 'bundle')
            ->sum('invoice_detail.subtotal');

        $sisaPaketBulat = (int) floor(($sisaPaket ?? 0) + 0.001);

        return [
            'paket' => $paket,
            // Tidak lebih kecil dari paket saat ini, agar invoice lama tetap bisa disimpan
            'max' => max($paket, $sisaPaketBulat),
            // Jika qty paket = sisa paket SO, invoice ini menutup bundle: nilainya = sisa nilai bundle SO
            'sisa_paket' => $sisaPaketBulat,
            'closing_value' => round($info['so_value'] - $otherBundleValue, 2),
            'so_paket' => $info['so_paket'],
            'so_value' => $info['so_value'],
            'per_paket' => $info['per_paket'],
        ];
    }

    /**
     * Qty SO per produk yang masih bisa dipakai invoice ini
     * (qty SO dikurangi qty di invoice LAIN dari SO yang sama)
     */
    private function getAvailableQtyForInvoice(Invoice $invoice, array $produkIds): array
    {
        if (empty($produkIds)) {
            return [];
        }

        $soQty = SalesOrderDetail::where('sales_order_id', $invoice->sales_order_id)
            ->whereIn('produk_id', $produkIds)
            ->where('is_bundle_item', 0)
            ->whereNull('bundle_id')
            ->groupBy('produk_id')
            ->selectRaw('produk_id, SUM(quantity) as qty')
            ->pluck('qty', 'produk_id');

        $otherInvoicedQty = InvoiceDetail::join('invoice', 'invoice.id', '=', 'invoice_detail.invoice_id')
            ->where('invoice.sales_order_id', $invoice->sales_order_id)
            ->where('invoice.id', '!=', $invoice->id)
            ->whereIn('invoice_detail.produk_id', $produkIds)
            ->where('invoice_detail.is_bundle_item', 0)
            ->whereNull('invoice_detail.bundle_id')
            ->groupBy('invoice_detail.produk_id')
            ->selectRaw('invoice_detail.produk_id, SUM(invoice_detail.quantity) as qty')
            ->pluck('qty', 'produk_id');

        $available = [];
        foreach ($produkIds as $produkId) {
            $available[$produkId] = (float) ($soQty[$produkId] ?? 0) - (float) ($otherInvoicedQty[$produkId] ?? 0);
        }

        return $available;
    }

    /**
     * Tarif PPN invoice (persen). Diambil dari SO; fallback dihitung dari nilai PPN invoice.
     */
    private function getInvoicePpnRate(Invoice $invoice): float
    {
        if ((float) $invoice->ppn <= 0) {
            return 0;
        }

        $soRate = (float) optional($invoice->salesOrder)->ppn;
        if ($soRate > 0) {
            return $soRate;
        }

        $dpp = (float) $invoice->subtotal - (float) $invoice->diskon_nominal;
        return $dpp > 0 ? ((float) $invoice->ppn / $dpp) * 100 : 0;
    }

    /**
     * Pastikan jurnal invoice ada, seimbang, dan piutangnya sama dengan total invoice.
     * Observer menelan error jurnal, jadi dicek ulang di sini agar perubahan dibatalkan jika gagal.
     */
    private function assertInvoiceJournalValid(Invoice $invoice): void
    {
        $entries = $invoice->journalEntries()->get();
        $totalDebit = (float) $entries->sum('debit');
        $totalKredit = (float) $entries->sum('kredit');

        if (
            $entries->isEmpty()
            || abs($totalDebit - $totalKredit) > 0.01
            || abs($totalDebit - (float) $invoice->total) > 0.01
        ) {
            throw new \Exception('Jurnal invoice gagal diperbarui (debit: ' . $totalDebit . ', kredit: ' . $totalKredit . ', total invoice: ' . $invoice->total . '). Perubahan dibatalkan.');
        }
    }

    private function validateInvoiceQuantities(Request $request)
    {
        $salesOrderId = $request->sales_order_id;
        $errors = [];

        foreach ($request->items as $index => $item) {
            // Skip virtual parent items (they don't have produk_id and are just containers)
            if (($item['item_type'] ?? 'produk') === 'bundle' && empty($item['produk_id'])) {
                continue;
            }

            $produkId = $item['produk_id'];
            $qtyRequested = $item['qty'];
            $isBundleItem = filter_var($item['is_bundle_item'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $bundleId = $item['bundle_id'] ?? null;

            // Get original qty from sales order
            $soDetailQuery = SalesOrderDetail::where('sales_order_id', $salesOrderId)
                ->where('produk_id', $produkId)
                ->where('is_bundle_item', $isBundleItem ? 1 : 0);
                
            if ($bundleId) {
                $soDetailQuery->where('bundle_id', $bundleId);
            } else {
                $soDetailQuery->whereNull('bundle_id');
            }
            
            $soDetail = $soDetailQuery->first();

            if (!$soDetail) {
                $errors[] = "Produk {$item['nama_produk']} tidak ditemukan dalam Sales Order";
                continue;
            }

            // Get qty already invoiced for this product
            $invoicedQuery = InvoiceDetail::join('invoice', 'invoice.id', '=', 'invoice_detail.invoice_id')
                ->where('invoice.sales_order_id', $salesOrderId)
                ->where('invoice_detail.produk_id', $produkId)
                ->where('invoice_detail.is_bundle_item', $isBundleItem ? 1 : 0);
                
            if ($bundleId) {
                $invoicedQuery->where('invoice_detail.bundle_id', $bundleId);
            } else {
                $invoicedQuery->whereNull('invoice_detail.bundle_id');
            }
                
            $qtyAlreadyInvoiced = $invoicedQuery->sum('invoice_detail.quantity');

            // Calculate available qty
            $qtyAvailable = $soDetail->quantity - $qtyAlreadyInvoiced;

            // Check if requested qty exceeds available
            if ($qtyRequested > $qtyAvailable) {
                $qtyInvoiced = $qtyAlreadyInvoiced > 0 ? " (sudah di-invoice: {$qtyAlreadyInvoiced})" : "";
                $errors[] = "Produk {$item['nama_produk']}: Qty {$qtyRequested} melebihi qty yang tersedia {$qtyAvailable} dari total SO {$soDetail->quantity}{$qtyInvoiced}";
            }

            // Check if requested qty is less than minimum
            if ($qtyRequested <= 0) {
                $errors[] = "Produk {$item['nama_produk']}: Qty harus lebih dari 0";
            }
        }

        if (!empty($errors)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $errors
                ], 422);
            }
            
            return redirect()->back()
                ->withInput()
                ->with('error', 'Validasi gagal: ' . implode(', ', $errors));
        }

        return null;
    }

    /**
     * Public method to update sales order status that can be called from other controllers
     */
    public static function updateSalesOrderStatusFromPayment($salesOrderId)
    {
        $instance = new self();
        return $instance->updateSalesOrderStatus($salesOrderId);
    }
}
