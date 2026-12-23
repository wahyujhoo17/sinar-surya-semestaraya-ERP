<?php

namespace App\Http\Controllers\Pembelian;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pembelian\helpers\PaginationHelper;
use App\Models\PurchaseOrder;
use App\Models\PenerimaanBarang;
use App\Models\PenerimaanBarangDetail;
use App\Models\Gudang;
use App\Models\Supplier;
use App\Models\StokProduk;
use App\Models\RiwayatStok;
use App\Models\LogAktivitas;
use App\Models\JurnalUmum;
use App\Models\AkunAkuntansi;
use App\Models\AccountingConfiguration;
use App\Models\PeriodeAkuntansi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PenerimaanBarangController extends Controller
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

    /**
     * Tampilkan daftar penerimaan barang
     */
    public function index(Request $request)
    {
        $query = PenerimaanBarang::with(['purchaseOrder', 'supplier', 'gudang', 'user']);

        // --- Bagian Filter dan Sorting --- 
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status', 'semua'), // Default to 'semua' (all statuses)
            'date_filter' => $request->input('date_filter'),
            'date_start' => $request->input('date_start'),
            'date_end' => $request->input('date_end'),
            'supplier_id' => $request->input('supplier_id'),
            'purchase_order_id' => $request->input('purchase_order_id'),
            'gudang_id' => $request->input('gudang_id'),
            'sort_by' => $request->input('sort_by', 'tanggal'), // Default to tanggal
            'sort_direction' => $request->input('sort_direction', 'desc'), // Default to desc (newest first)
        ];

        if ($filters['search']) {
            $query->where(function ($q) use ($filters) {
                $q->where('nomor', 'like', '%' . $filters['search'] . '%')
                    ->orWhereHas('purchaseOrder', function ($poQuery) use ($filters) {
                        $poQuery->where('nomor', 'like', '%' . $filters['search'] . '%');
                    })
                    ->orWhereHas('supplier', function ($sQuery) use ($filters) {
                        $sQuery->where('nama', 'like', '%' . $filters['search'] . '%');
                    });
            });
        }
        // Only filter by status if it's not 'semua' (all)
        if ($filters['status'] && $filters['status'] !== 'semua') {
            $query->where('penerimaan_barang.status', $filters['status']);
        }
        if ($filters['supplier_id']) {
            $query->where('supplier_id', $filters['supplier_id']);
        }
        if ($filters['gudang_id']) {
            $query->where('gudang_id', $filters['gudang_id']);
        }
        if ($filters['purchase_order_id']) {
            $query->whereHas('purchaseOrder', function ($poQuery) use ($filters) {
                $poQuery->where('nomor', 'like', '%' . $filters['purchase_order_id'] . '%');
            });
        }

        // Implement date filtering logic
        if ($filters['date_filter']) {
            switch ($filters['date_filter']) {
                case 'today':
                    $query->whereDate('tanggal', today());
                    break;
                case 'yesterday':
                    $query->whereDate('tanggal', today()->subDay());
                    break;
                case 'this_week':
                    $startOfWeek = now()->startOfWeek();
                    $endOfWeek = now()->endOfWeek();
                    $query->whereBetween('tanggal', [$startOfWeek, $endOfWeek]);
                    break;
                case 'last_week':
                    $startOfWeek = now()->subWeek()->startOfWeek();
                    $endOfWeek = now()->subWeek()->endOfWeek();
                    $query->whereBetween('tanggal', [$startOfWeek, $endOfWeek]);
                    break;
                case 'this_month':
                    $startOfMonth = now()->startOfMonth();
                    $endOfMonth = now()->endOfMonth();
                    $query->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);
                    break;
                case 'last_month':
                    $startOfMonth = now()->subMonth()->startOfMonth();
                    $endOfMonth = now()->subMonth()->endOfMonth();
                    $query->whereBetween('tanggal', [$startOfMonth, $endOfMonth]);
                    break;
                case 'range':
                    if ($filters['date_start'] && $filters['date_end']) {
                        $query->whereBetween('tanggal', [$filters['date_start'], $filters['date_end']]);
                    } elseif ($filters['date_start']) {
                        $query->whereDate('tanggal', '>=', $filters['date_start']);
                    } elseif ($filters['date_end']) {
                        $query->whereDate('tanggal', '<=', $filters['date_end']);
                    }
                    break;
            }
        }

        // Handle column sorting
        switch ($filters['sort_by']) {
            case 'nomor':
                $query->orderBy('nomor', $filters['sort_direction']);
                break;
            case 'tanggal':
                $query->orderBy('tanggal', $filters['sort_direction']);
                break;
            case 'supplier':
                $query->join('supplier', 'penerimaan_barang.supplier_id', '=', 'supplier.id')
                    ->orderBy('supplier.nama', $filters['sort_direction'])
                    ->select('penerimaan_barang.*');
                break;
            case 'gudang':
                $query->join('gudang', 'penerimaan_barang.gudang_id', '=', 'gudang.id')
                    ->orderBy('gudang.nama', $filters['sort_direction'])
                    ->select('penerimaan_barang.*');
                break;
            case 'po_number':
                $query->join('purchase_order', 'penerimaan_barang.po_id', '=', 'purchase_order.id')
                    ->orderBy('purchase_order.nomor', $filters['sort_direction'])
                    ->select('penerimaan_barang.*');
                break;
            case 'status':
                $query->orderBy('status', $filters['sort_direction']);
                break;
            default:
                $query->orderBy('tanggal', 'desc');
                break;
        }

        $per_page = $request->input('per_page', 15);
        $penerimaanBarangs = $query->paginate($per_page)->appends($filters);

        if ($request->ajax()) {
            try {
                // Render table HTML
                $tableHtml = view('pembelian.Penerimaan_barang._table', [
                    'penerimaanBarangs' => $penerimaanBarangs,
                    'filters' => $filters
                ])->render();

                // Try to render pagination, but provide fallback if it fails
                $paginationHtml = '';
                try {
                    // Use the custom pagination template directly
                    $paginationHtml = $penerimaanBarangs->links('vendor.pagination.tailwind-custom')->toHtml();
                } catch (\Exception $paginationException) {
                    // If pagination view fails, create a simple fallback pagination
                    try {
                        // First try our controller method
                        $paginationHtml = $this->generateSimplePagination($penerimaanBarangs);
                    } catch (\Exception $e) {
                        // If that fails too, try the helper class
                        try {
                            if (class_exists('\\App\\Http\\Controllers\\Pembelian\\helpers\\PaginationHelper')) {
                                $paginationHtml = \App\Http\Controllers\Pembelian\helpers\PaginationHelper::generateSimplePagination($penerimaanBarangs);
                            } else {
                                // Ultimate fallback - very minimal pagination
                                $paginationHtml = '<div class="alert alert-warning">Error rendering pagination</div>';
                            }
                        } catch (\Exception $helperEx) {
                            $paginationHtml = '<div class="alert alert-warning">Pagination unavailable</div>';
                        }
                    }

                    // Log pagination error
                    \Illuminate\Support\Facades\Log::error('Pagination rendering failed: ' . $paginationException->getMessage(), [
                        'exception' => $paginationException->getMessage(),
                        'trace' => $paginationException->getTraceAsString()
                    ]);
                }

                return response()->json([
                    'table_html' => $tableHtml,
                    'pagination_html' => $paginationHtml,
                ]);
            } catch (\Exception $e) {
                // Return a more graceful error response for AJAX requests
                return response()->json([
                    'error' => true,
                    'message' => $e->getMessage(),
                    'table_html' => '<div class="p-4 text-center text-red-500">Error loading data: ' . $e->getMessage() . '</div>',
                    'pagination_html' => '',
                ], 500);
            }
        }

        // Data untuk view utama (non-AJAX)
        $statusCounts = PenerimaanBarang::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        /**
         * Generate a simple HTML pagination as a fallback when view rendering fails
         *
         * @param \Illuminate\Pagination\LengthAwarePaginator $paginator
         * @return string
         */
        $suppliers = Supplier::orderBy('nama')->get();
        $gudangs = Gudang::orderBy('nama')->get();

        return view('pembelian.Penerimaan_barang.index', array_merge([
            'penerimaanBarangs' => $penerimaanBarangs,
            'statusCounts' => $statusCounts,
            'suppliers' => $suppliers,
            'gudangs' => $gudangs,
        ], $filters));
    }

    /**
     * Buat jurnal otomatis penerimaan barang.
     *
     * Debit : Persediaan (harga setelah diskon + ongkos kirim)
     * Debit : PPN Masukan (jika ada PPN)
     * Kredit: Hutang Usaha
     *
     * Kalau jurnal tidak bisa dibuat, penerimaan ikut dibatalkan supaya stok
     * dan neraca tidak pernah berbeda.
     */
    private function createJournalForPurchaseReceipt($penerimaan, $po)
    {
        // Nilai penerimaan ini = nilai kumulatif sesudah dikurangi sebelum
        // penerimaan, supaya pembulatan penerimaan bertahap tidak menumpuk.
        $qtySesudah = $po->details->pluck('quantity_diterima', 'id')->map(fn($qty) => (float) $qty)->all();
        $qtySebelum = $qtySesudah;
        foreach ($penerimaan->details as $detail) {
            $qtySebelum[$detail->po_detail_id] -= (float) $detail->quantity;
        }

        $sesudah = $po->nilaiDiterima($qtySesudah);
        $sebelum = $po->nilaiDiterima($qtySebelum);

        $totalPPN = round($sesudah['ppn'] - $sebelum['ppn'], 2);
        $totalPersediaan = round(
            $sesudah['barang'] - $sebelum['barang'] + $sesudah['ongkir'] - $sebelum['ongkir'],
            2
        );
        $totalHutang = round($totalPersediaan + $totalPPN, 2);

        // Barang gratis atau diskon 100%: tidak ada hutang yang perlu dicatat
        if ($totalHutang == 0) {
            return;
        }

        $akunPersediaan = AccountingConfiguration::get('pembelian.persediaan_pembelian')
            ?: AccountingConfiguration::get('pembelian.pembelian');
        $akunHutang = AccountingConfiguration::get('pembelian.hutang_usaha');
        $akunPPN = AccountingConfiguration::get('pembelian.ppn_masuk');

        if (!$akunPersediaan || !$akunHutang || ($totalPPN > 0 && !$akunPPN)) {
            throw new \Exception('Akun Persediaan, Hutang Usaha, atau PPN Masukan untuk pembelian belum diatur di konfigurasi akuntansi. Penerimaan belum disimpan.');
        }

        $noReferensi = 'GR-' . $penerimaan->nomor . '-' . date('YmdHis');
        $keterangan = "Penerimaan Barang {$penerimaan->nomor} dari PO {$po->nomor} - Supplier: " . ($po->supplier ? $po->supplier->nama : 'N/A');

        $baris = [
            [$akunPersediaan, $totalPersediaan, 0, $keterangan],
            [$akunPPN, $totalPPN, 0, "PPN Masukan {$po->ppn}% - " . $keterangan],
            [$akunHutang, 0, $totalHutang, $keterangan],
        ];

        foreach ($baris as [$akunId, $debit, $kredit, $keteranganBaris]) {
            if ($debit == 0 && $kredit == 0) {
                continue;
            }

            JurnalUmum::create([
                'tanggal' => $penerimaan->tanggal,
                'no_referensi' => $noReferensi,
                'akun_id' => $akunId,
                'debit' => $debit,
                'kredit' => $kredit,
                'keterangan' => \Illuminate\Support\Str::limit($keteranganBaris, 250),
                'jenis_jurnal' => 'umum',
                'sumber' => 'penerimaan_barang',
                'ref_type' => PenerimaanBarang::class,
                'ref_id' => $penerimaan->id,
                'user_id' => Auth::id(),
                'is_posted' => true,
                'posted_at' => now(),
                'posted_by' => Auth::id(),
            ]);
        }
    }

    /**
     * Tampilkan form penerimaan barang (pilih PO yang belum selesai)
     */
    public function create(Request $request)
    {
        $poQuery = PurchaseOrder::with(['supplier', 'details.produk'])
            ->where('status', '!=', 'selesai')
            ->where('status', '!=', 'draft')
            ->where('status', '!=', 'dibatalkan')
            ->where('status_penerimaan', '!=', 'diterima'); // Exclude POs where all items are already fully received
        if ($request->filled('q')) {
            $search = $request->q;
            $poQuery->where(function ($q) use ($search) {
                $q->where('nomor', 'like', '%' . $search . '%')
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('nama', 'like', '%' . $search . '%');
                    });
            });
        }
        $purchaseOrders = $poQuery->orderBy('created_at', 'desc')->paginate(10);

        // Return JSON for AJAX requests (search & pagination)
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'data' => $purchaseOrders->items(),
                'current_page' => $purchaseOrders->currentPage(),
                'last_page' => $purchaseOrders->lastPage(),
                'from' => $purchaseOrders->firstItem(),
                'to' => $purchaseOrders->lastItem(),
                'total' => $purchaseOrders->total(),
                'pagination_html' => $purchaseOrders->links('vendor.pagination.simple-ajax')->toHtml(),
            ]);
        }

        $gudangs = Gudang::all();
        return view('pembelian.Penerimaan_barang.create', compact('purchaseOrders', 'gudangs'));
    }

    /**
     * Simpan penerimaan barang
     */
    public function store(Request $request)
    {
        $request->validate([
            'po_id' => 'required|exists:purchase_order,id',
            'gudang_id' => 'required|exists:gudang,id',
            'tanggal' => 'required|date',
            'items' => 'required|array',
            'items.*.id' => 'required|exists:purchase_order_detail,id',
            'items.*.qty_diterima' => 'required|numeric|min:0',
            'items.*.lokasi_rak' => 'nullable|string|max:100', // Add validation for lokasi_rak
        ]);

        DB::beginTransaction();
        try {
            $po = PurchaseOrder::with('details')->lockForUpdate()->findOrFail($request->po_id);

            // Form bisa saja dibuka sebelum PO dibatalkan
            if ($po->status === 'dibatalkan') {
                throw new \Exception("{$po->nomor} sudah dibatalkan, barang tidak dapat diterima.");
            }

            // Generate nomor penerimaan barang otomatis
            $nomor = 'GR-' . date('Ymd') . '-' . str_pad((PenerimaanBarang::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);

            // Buat record penerimaan barang utama
            $penerimaan = PenerimaanBarang::create([
                'nomor' => $nomor,
                'tanggal' => $request->tanggal,
                'po_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'user_id' => \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::id() : null,
                'gudang_id' => $request->gudang_id,
                'nomor_surat_jalan' => $request->nomor_surat_jalan,
                'tanggal_surat_jalan' => $request->tanggal_surat_jalan,
                'catatan' => $request->catatan,
                'status' => 'parsial', // Default status
            ]);

            $anyItemReceived = false;
            $allItemsFullyReceived = true;  // Flag to check if all PO items are fully received

            foreach ($request->items as $item) {
                $poDetail = $po->details->where('id', $item['id'])->first();

                // Skip jika tidak ada barang yang diterima

                $anyItemReceived = true;
                $qtySisa = $poDetail->quantity - ($poDetail->quantity_diterima ?? 0);

                // Validasi: qty diterima tidak boleh melebihi sisa PO
                if ($item['qty_diterima'] > $qtySisa) {
                    throw new \Exception('Qty diterima tidak boleh melebihi sisa PO.');
                }

                // Buat record detail penerimaan barang (sesuaikan dengan field di database)
                PenerimaanBarangDetail::create([
                    'penerimaan_id' => $penerimaan->id,
                    'po_detail_id' => $poDetail->id,
                    'produk_id' => $poDetail->produk_id,
                    'nama_item' => $poDetail->produk ? $poDetail->produk->nama : ($poDetail->nama_item ?? 'Item #' . $poDetail->id),
                    'deskripsi' => $poDetail->deskripsi,
                    'quantity' => $item['qty_diterima'], // Gunakan field quantity sesuai model
                    'satuan_id' => $poDetail->satuan_id,
                    'keterangan' => $item['catatan'] ?? null, // Gunakan field keterangan sesuai model
                ]);

                // Update qty yang diterima di PO detail
                $poDetail->quantity_diterima = ($poDetail->quantity_diterima ?? 0) + $item['qty_diterima'];
                $poDetail->save();

                // Update stok gudang
                if ($poDetail->produk_id) {
                    $this->updateStokGudang(
                        $poDetail->produk_id,
                        $request->gudang_id,
                        $item['qty_diterima'],
                        $penerimaan->id,
                        $item['lokasi_rak'] ?? null
                    );
                }

                // Jika setelah penerimaan ini masih ada sisa yang belum diterima, maka tidak selesai
                if ($poDetail->quantity_diterima < $poDetail->quantity) {
                    $allItemsFullyReceived = false;
                }
            }

            // Validasi minimal satu item diterima
            if (!$anyItemReceived) {
                throw new \Exception('Minimal harus ada 1 item yang diterima');
            }

            // Update status penerimaan barang jika semua barang sudah diterima penuh
            if ($allItemsFullyReceived) {
                $penerimaan->status = 'selesai';
                $penerimaan->save();
            }

            // Update status PO berdasarkan penerimaan barang
            // Ensure $po is an instance of PurchaseOrder before passing
            if ($po instanceof PurchaseOrder) {
                $this->updatePurchaseOrderStatus($po);
            } else {
                // Log an error if $po is not the expected type
                \Illuminate\Support\Facades\Log::error('Expected PurchaseOrder instance but got ' . get_class($po), ['po_id' => $request->po_id]);
            }


            $this->logUserAktivitas('tambah', 'penerimaan_barang', $penerimaan->id, 'Membuat penerimaan barang: ' . $penerimaan->nomor);
            $this->logUserAktivitas('tambah', 'purchase_order', $po->id, 'Membuat penerimaan barang: ' . $penerimaan->nomor);

            // Create automatic journal entry for this purchase receipt
            // Load details relation for journal creation
            $penerimaan->load('details');
            $this->createJournalForPurchaseReceipt($penerimaan, $po);

            DB::commit();

            // Check if the request wants JSON response
            if ($request->ajax() || $request->expectsJson() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => true,
                    'message' => 'Penerimaan barang berhasil disimpan dengan nomor ' . $nomor,
                    'redirect' => route('pembelian.penerimaan-barang.index')
                ]);
            }

            return redirect()->route('pembelian.penerimaan-barang.index')
                ->with('success', 'Penerimaan barang berhasil disimpan dengan nomor ' . $nomor);
        } catch (\Exception $e) {
            DB::rollBack();

            // For AJAX requests, return JSON error
            if ($request->ajax() || $request->expectsJson() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Update status PO berdasarkan status penerimaan
     */
    private function updatePurchaseOrderStatus(PurchaseOrder $po)
    {
        $po->refresh(); // Refresh model untuk mendapatkan data terbaru

        $allReceived = true;
        $anyReceived = false;

        foreach ($po->details as $detail) {
            // Jika ada quantity yang belum diterima, berarti belum selesai
            if (($detail->quantity_diterima ?? 0) < $detail->quantity) {
                $allReceived = false;
            }

            // Jika ada quantity yang sudah diterima, berarti ada sebagian
            if (($detail->quantity_diterima ?? 0) > 0) {
                $anyReceived = true;
            }
        }

        if ($allReceived) {
            $po->status_penerimaan = 'diterima';
        } else if ($anyReceived) {
            $po->status_penerimaan = 'sebagian';
        } else {
            $po->status_penerimaan = 'belum_diterima';
        }

        // Jika selesai terima dan sudah bayar, maka PO selesai
        if ($po->status_penerimaan == 'diterima' && $po->status_pembayaran == 'lunas') {
            $po->status = 'selesai';
            $po->save();

            // Update harga beli rata-rata ketika PO selesai melalui penerimaan barang
            \App\Http\Controllers\Pembelian\PurchasingOrderController::updateHargaBeliTerbaruFromExternalController($po->id);
        } else if ($po->status != 'dibatalkan') {
            // Jika bukan dibatalkan, maka status jadi approved (proses)
            $po->status = 'dikirim';
            $po->save();
        } else {
            $po->save();
        }
    }

    /**
     * Update stok gudang dan catat history
     */
    private function updateStokGudang($produkId, $gudangId, $jumlahMasuk, $referensiId, $lokasiRak = null)
    {
        // Cari stok yang sudah ada atau buat baru
        $stok = StokProduk::firstOrNew([
            'produk_id' => $produkId,
            'gudang_id' => $gudangId
        ]);

        // Catat jumlah sebelumnya untuk history
        $jumlahSebelum = $stok->jumlah ?? 0;

        // Jika baru dibuat, isi nilai default
        if (!$stok->exists) {
            $stok->jumlah = 0;
            $stok->lokasi_rak = $lokasiRak ?? '-';
        }
        // Jika ada nilai lokasi rak baru, update
        else if ($lokasiRak) {
            $stok->lokasi_rak = $lokasiRak;
        }

        // Update jumlah stok
        $stok->jumlah += $jumlahMasuk;
        $stok->save();

        // Catat riwayat stok
        RiwayatStok::create([
            'stok_id' => $stok->id,
            'produk_id' => $produkId,
            'gudang_id' => $gudangId,
            'user_id' => \Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::id() : null,
            'jumlah_sebelum' => $jumlahSebelum,
            'jumlah_perubahan' => $jumlahMasuk,
            'jumlah_setelah' => $stok->jumlah,
            'jenis' => 'masuk',
            'referensi_tipe' => 'penerimaan_barang',
            'referensi_id' => $referensiId,
            'keterangan' => 'Penerimaan barang dari Purchase Order'
        ]);
    }

    /**
     * Tampilkan detail penerimaan barang
     */
    public function show($id)
    {
        $penerimaan = PenerimaanBarang::with(['purchaseOrder', 'supplier', 'gudang', 'user', 'details.produk'])->findOrFail($id);

        $bolehBatalkan = $penerimaan->status !== 'batal'
            && Auth::user()->hasPermission('penerimaan_barang.delete');
        $kendalaBatal = $bolehBatalkan ? $this->kendalaPembatalan($penerimaan) : [];

        $rincianBatal = $bolehBatalkan && !$kendalaBatal ? $this->rincianPembatalan($penerimaan) : null;

        return view('pembelian.Penerimaan_barang.show', compact('penerimaan', 'bolehBatalkan', 'kendalaBatal', 'rincianBatal'));
    }

    /**
     * Tampilkan form edit penerimaan barang
     */
    public function edit($id)
    {
        $penerimaan = PenerimaanBarang::with(['details.produk', 'purchaseOrder', 'gudang'])->findOrFail($id);
        $gudangs = Gudang::all();
        return view('pembelian.Penerimaan_barang.edit', compact('penerimaan', 'gudangs'));
    }

    /**
     * Update penerimaan barang
     */
    public function update(Request $request, $id)
    {
        $penerimaan = PenerimaanBarang::findOrFail($id);
        $request->validate([
            'gudang_id' => 'required|exists:gudang,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string',
        ]);
        $penerimaan->update([
            'gudang_id' => $request->gudang_id,
            'tanggal' => $request->tanggal,
            'catatan' => $request->catatan,
        ]);

        // Log aktivitas user - update penerimaan barang
        $this->logUserAktivitas(
            'Mengupdate penerimaan barang',
            'Penerimaan Barang',
            $penerimaan->id,
            'Nomor: ' . $penerimaan->nomor
        );

        return redirect()->route('pembelian.penerimaan-barang.index')->with('success', 'Data berhasil diupdate.');
    }

    /**
     * Batalkan penerimaan barang: jurnal dibalik dengan nilai yang sama, stok
     * dikeluarkan lagi, dan jumlah diterima di PO dikembalikan.
     *
     * Jurnal lama tidak dihapus. Jurnal pembalik bertanggal hari pembatalan,
     * sehingga neraca bulan-bulan sebelumnya tidak berubah.
     */
    public function batalkan(Request $request, $id)
    {
        abort_unless(
            Auth::user()->hasPermission('penerimaan_barang.delete'),
            403,
            'Anda tidak memiliki izin untuk membatalkan penerimaan barang.'
        );

        $request->validate(['alasan' => 'nullable|string|max:150']);
        $alasan = trim((string) $request->alasan);

        $poId = PenerimaanBarang::findOrFail($id)->po_id;

        try {
            $nomor = DB::transaction(function () use ($id, $poId, $alasan) {
                // Kunci PO lebih dulu, urutannya sama dengan store()
                $po = PurchaseOrder::lockForUpdate()->findOrFail($poId);
                $penerimaan = PenerimaanBarang::with('details')->lockForUpdate()->findOrFail($id);
                $penerimaan->setRelation('purchaseOrder', $po);

                $kendala = $this->kendalaPembatalan($penerimaan, true);
                if ($kendala) {
                    throw new \DomainException(implode(' ', $kendala));
                }

                $this->balikJurnalPenerimaan($penerimaan, $po, $alasan);
                $this->keluarkanStokPenerimaan($penerimaan);

                foreach ($penerimaan->details as $detail) {
                    $poDetail = $po->details->firstWhere('id', $detail->po_detail_id);
                    if ($poDetail) {
                        $poDetail->quantity_diterima = max(0, $poDetail->quantity_diterima - $detail->quantity);
                        $poDetail->save();
                    }
                }

                $penerimaan->status = 'batal';
                $penerimaan->save();

                $this->updatePurchaseOrderStatus($po);

                $keterangan = "Membatalkan penerimaan barang: {$penerimaan->nomor}" . ($alasan !== '' ? " - Alasan: {$alasan}" : '');
                $this->logUserAktivitas('batalkan', 'penerimaan_barang', $penerimaan->id, $keterangan);
                $this->logUserAktivitas('batalkan', 'purchase_order', $po->id, $keterangan);

                return $penerimaan->nomor;
            });
        } catch (\DomainException $e) {
            return redirect()->route('pembelian.penerimaan-barang.show', $id)->with('error', $e->getMessage());
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('Gagal membatalkan penerimaan barang', ['penerimaan_id' => $id, 'error' => $e->getMessage()]);

            return redirect()->route('pembelian.penerimaan-barang.show', $id)
                ->with('error', 'Penerimaan gagal dibatalkan. Tidak ada data yang berubah, silakan coba lagi.');
        }

        return redirect()->route('pembelian.penerimaan-barang.show', $id)
            ->with('success', "Penerimaan {$nomor} dibatalkan. Stok, hutang, dan persediaan sudah disesuaikan.");
    }

    /**
     * Alasan mengapa penerimaan belum bisa dibatalkan (kosong = boleh).
     */
    private function kendalaPembatalan(PenerimaanBarang $penerimaan, bool $kunci = false): array
    {
        if ($penerimaan->status === 'batal') {
            return ['Penerimaan ini sudah dibatalkan.'];
        }

        $kendala = [];
        $po = $penerimaan->purchaseOrder;

        $sudahDibayar = $po->status === 'selesai'
            || $po->status_pembayaran !== 'belum_bayar'
            || $po->daftarPembayaran()->isNotEmpty();
        if ($sudahDibayar) {
            $kendala[] = "{$po->nomor} sudah memiliki pembayaran.";
        }

        if ($po->retur()->exists()) {
            $kendala[] = "{$po->nomor} sudah memiliki retur pembelian.";
        }

        $periode = PeriodeAkuntansi::getPeriodeForDate(today());
        if ($periode && !$periode->allowsPosting()) {
            $kendala[] = 'Periode akuntansi hari ini sudah ditutup.';
        }

        $perluKeluar = $this->jumlahPerProduk($penerimaan);
        $stok = StokProduk::where('gudang_id', $penerimaan->gudang_id)
            ->whereIn('produk_id', $perluKeluar->keys())
            ->when($kunci, fn($q) => $q->lockForUpdate())
            ->get()
            ->groupBy('produk_id');

        foreach ($perluKeluar as $produkId => $jumlah) {
            $tersedia = $stok->has($produkId) ? (float) $stok[$produkId]->first()->jumlah : 0;
            if (round($jumlah - $tersedia, 4) > 0) {
                $nama = $penerimaan->details->firstWhere('produk_id', $produkId)->nama_item;
                $kendala[] = sprintf(
                    'Stok %s tidak cukup (perlu dikeluarkan %s, tersedia %s).',
                    $nama,
                    $this->formatJumlah($jumlah),
                    $this->formatJumlah($tersedia)
                );
            }
        }

        return $kendala;
    }

    /**
     * Total barang yang diterima per produk (item tanpa produk tidak memengaruhi stok).
     */
    private function jumlahPerProduk(PenerimaanBarang $penerimaan)
    {
        return $penerimaan->details
            ->whereNotNull('produk_id')
            ->groupBy('produk_id')
            ->map(fn($details) => (float) $details->sum('quantity'))
            ->filter(fn($jumlah) => $jumlah > 0);
    }

    private function formatJumlah($jumlah): string
    {
        return rtrim(rtrim(number_format($jumlah, 4, ',', '.'), '0'), ',');
    }

    /**
     * Saldo jurnal penerimaan ini per akun (positif = debit, negatif = kredit).
     */
    private function saldoJurnalPenerimaan(PenerimaanBarang $penerimaan)
    {
        return JurnalUmum::where('ref_type', PenerimaanBarang::class)
            ->where('ref_id', $penerimaan->id)
            ->where('is_posted', true)
            ->orderBy('id')
            ->get()
            ->groupBy('akun_id')
            ->map(fn($baris) => round($baris->sum('debit') - $baris->sum('kredit'), 2))
            ->filter(fn($saldo) => $saldo != 0);
    }

    /**
     * Rincian yang akan berubah, ditampilkan di konfirmasi sebelum dibatalkan.
     */
    private function rincianPembatalan(PenerimaanBarang $penerimaan): array
    {
        $perluKeluar = $this->jumlahPerProduk($penerimaan);
        $stokSekarang = StokProduk::where('gudang_id', $penerimaan->gudang_id)
            ->whereIn('produk_id', $perluKeluar->keys())
            ->pluck('jumlah', 'produk_id');

        $saldoPerAkun = $this->saldoJurnalPenerimaan($penerimaan);
        $namaAkun = AkunAkuntansi::whereIn('id', $saldoPerAkun->keys())->pluck('nama', 'id');

        return [
            'stok' => $perluKeluar->map(fn($jumlah, $produkId) => [
                'nama' => $penerimaan->details->firstWhere('produk_id', $produkId)->nama_item,
                'sebelum' => $this->formatJumlah($stokSekarang[$produkId]),
                'keluar' => $this->formatJumlah($jumlah),
                'sesudah' => $this->formatJumlah($stokSekarang[$produkId] - $jumlah),
            ])->values(),
            'jurnal' => $saldoPerAkun->map(fn($saldo, $akunId) => [
                'nama' => $namaAkun[$akunId] ?? 'Akun #' . $akunId,
                'nilai' => abs($saldo),
            ])->values(),
        ];
    }

    /**
     * Buat jurnal pembalik sebesar saldo jurnal penerimaan ini di setiap akun.
     */
    private function balikJurnalPenerimaan(PenerimaanBarang $penerimaan, PurchaseOrder $po, string $alasan): void
    {
        $saldoPerAkun = $this->saldoJurnalPenerimaan($penerimaan);

        $noReferensi = 'BATAL-' . $penerimaan->nomor . '-' . now()->format('YmdHis');
        $keterangan = "Pembatalan Penerimaan Barang {$penerimaan->nomor} dari PO {$po->nomor}"
            . ($alasan !== '' ? " - {$alasan}" : '');

        foreach ($saldoPerAkun as $akunId => $saldo) {
            JurnalUmum::create([
                'tanggal' => today(),
                'no_referensi' => $noReferensi,
                'akun_id' => $akunId,
                'debit' => $saldo < 0 ? abs($saldo) : 0,
                'kredit' => $saldo > 0 ? $saldo : 0,
                'keterangan' => \Illuminate\Support\Str::limit($keterangan, 250),
                // Halaman Jurnal Umum hanya menampilkan jenis 'umum'
                'jenis_jurnal' => 'umum',
                'sumber' => 'penerimaan_barang',
                'ref_type' => PenerimaanBarang::class,
                'ref_id' => $penerimaan->id,
                'user_id' => Auth::id(),
                'is_posted' => true,
                'posted_at' => now(),
                'posted_by' => Auth::id(),
            ]);
        }
    }

    /**
     * Keluarkan kembali stok yang masuk dari penerimaan ini dan catat riwayatnya.
     */
    private function keluarkanStokPenerimaan(PenerimaanBarang $penerimaan): void
    {
        foreach ($this->jumlahPerProduk($penerimaan) as $produkId => $jumlah) {
            $stok = StokProduk::where('produk_id', $produkId)
                ->where('gudang_id', $penerimaan->gudang_id)
                ->firstOrFail();

            $jumlahSebelum = $stok->jumlah;
            $stok->jumlah = $jumlahSebelum - $jumlah;
            $stok->save();

            RiwayatStok::create([
                'stok_id' => $stok->id,
                'produk_id' => $produkId,
                'gudang_id' => $penerimaan->gudang_id,
                'user_id' => Auth::id(),
                'jumlah_sebelum' => $jumlahSebelum,
                'jumlah_perubahan' => -$jumlah,
                'jumlah_setelah' => $stok->jumlah,
                'jenis' => 'keluar',
                'referensi_tipe' => 'penerimaan_barang',
                'referensi_id' => $penerimaan->id,
                'keterangan' => "Pembatalan penerimaan barang {$penerimaan->nomor}",
            ]);
        }
    }

    /**
     * Penerimaan tidak dihapus karena stok dan jurnalnya akan tertinggal.
     * Gunakan batalkan() supaya semuanya ikut disesuaikan.
     */
    public function destroy($id)
    {
        return redirect()->route('pembelian.penerimaan-barang.show', $id)
            ->with('error', 'Penerimaan barang tidak dapat dihapus. Gunakan "Batalkan Penerimaan" supaya stok dan jurnal ikut disesuaikan.');
    }

    /**
     * Generate a simple HTML pagination as a fallback when view rendering fails
     *
     * @param \Illuminate\Pagination\LengthAwarePaginator $paginator
     * @return string
     */
    private function generateSimplePagination($paginator)
    {
        if (!$paginator->hasPages()) {
            return '';
        }

        $current = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $urlPrefix = $paginator->path() . '?page=';

        // Preserve existing query parameters
        $existingQuery = request()->query();
        unset($existingQuery['page']);
        $queryString = http_build_query($existingQuery);
        $separator = empty($queryString) ? '' : '&';

        // Build pagination HTML
        $html = '<div class="mt-4 flex justify-between items-center">';
        $html .= '<div class="text-sm text-gray-600">Showing page ' . $current . ' of ' . $lastPage . ' (' . $paginator->total() . ' records)</div>';
        $html .= '<div class="flex space-x-2">';

        // Previous button
        if ($current > 1) {
            $html .= '<a href="' . $urlPrefix . ($current - 1) . $separator . $queryString . '" class="px-3 py-1 bg-white border border-gray-300 rounded text-sm text-gray-700 hover:bg-gray-50">Previous</a>';
        } else {
            $html .= '<span class="px-3 py-1 bg-gray-100 border border-gray-300 rounded text-sm text-gray-400 cursor-not-allowed">Previous</span>';
        }

        // Next button
        if ($current < $lastPage) {
            $html .= '<a href="' . $urlPrefix . ($current + 1) . $separator . $queryString . '" class="px-3 py-1 bg-white border border-gray-300 rounded text-sm text-gray-700 hover:bg-gray-50">Next</a>';
        } else {
            $html .= '<span class="px-3 py-1 bg-gray-100 border border-gray-300 rounded text-sm text-gray-400 cursor-not-allowed">Next</span>';
        }

        $html .= '</div></div>';

        return $html;
    }
}
