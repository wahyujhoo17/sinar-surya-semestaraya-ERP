<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 'purchase_order';

    protected $fillable = [
        'nomor',
        'tanggal',
        'supplier_id',
        'pr_id',
        'user_id',
        'subtotal',
        'diskon_persen',
        'diskon_nominal',
        'ppn',
        'ongkos_kirim',
        'total',
        'status',  // Added missing status field
        'status_pembayaran', // 'belum_bayar', 'sebagian', 'lunas', 'kelebihan_bayar'
        'kelebihan_bayar', // jumlah kelebihan bayar
        'status_penerimaan', // 'belum_diterima', 'sebagian', 'diterima'
        'tanggal_pengiriman',
        'alamat_pengiriman',
        'catatan',
        'syarat_ketentuan'
    ];


    /**
     * Relasi ke Supplier
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /**
     * Relasi ke User
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Purchase Request
     */
    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class, 'pr_id');
    }

    /**
     * Relasi ke Detail Purchase Order
     */
    public function details()
    {
        return $this->hasMany(PurchaseOrderDetail::class, 'po_id');
    }

    /**
     * Relasi ke Penerimaan Barang
     */
    public function penerimaan()
    {
        return $this->hasMany(PenerimaanBarang::class, 'po_id');
    }

    /**
     * Relasi ke Detail Pembayaran Hutang
     */
    public function pembayaranDetails()
    {
        return $this->hasMany(PembayaranHutangDetail::class, 'purchase_order_id');
    }

    /**
     * Relasi ke Pembayaran Hutang (Header via Detail)
     */
    public function pembayaran()
    {
        return $this->belongsToMany(PembayaranHutang::class, 'pembayaran_hutang_detail', 'purchase_order_id', 'pembayaran_hutang_id')
            ->withPivot('jumlah', 'catatan')
            ->withTimestamps();
    }

    /**
     * Relasi ke Retur Pembelian
     */
    public function retur()
    {
        return $this->hasMany(ReturPembelian::class, 'purchase_order_id');
    }

    /**
     * Relasi ke Pengembalian Dana
     */
    public function pengembalianDana()
    {
        return $this->hasMany(PengembalianDana::class, 'purchase_order_id');
    }

    /**
     * Nilai PO untuk sejumlah barang yang diterima, sudah termasuk diskon item,
     * diskon PO, PPN, dan ongkos kirim.
     *
     * Diskon PO, PPN, dan ongkir dibagi sebanding dengan nilai barangnya,
     * sehingga saat semua barang diterima jumlahnya tepat sama dengan total PO.
     *
     * @param  array<int, float>  $qtyPerDetail  jumlah diterima per id detail PO
     * @return array{barang: float, ppn: float, ongkir: float}
     */
    public function nilaiDiterima(array $qtyPerDetail): array
    {
        $subtotal = $nilaiQty = $totalQty = $qtyDiterima = 0;

        foreach ($this->details as $detail) {
            $qtyPo = (float) $detail->quantity;
            if ($qtyPo <= 0) {
                continue;
            }

            $qty = min($qtyPo, max(0, (float) ($qtyPerDetail[$detail->id] ?? 0)));
            $nilaiItem = max(0, $qtyPo * $detail->harga - $detail->diskon_nominal);

            $subtotal += $nilaiItem;
            $nilaiQty += $nilaiItem * $qty / $qtyPo;
            $totalQty += $qtyPo;
            $qtyDiterima += $qty;
        }

        // Kalau semua barang bernilai 0, ongkir dibagi menurut jumlah barang
        $porsi = $subtotal > 0
            ? $nilaiQty / $subtotal
            : ($totalQty > 0 ? $qtyDiterima / $totalQty : 0);

        $setelahDiskon = max(0, $subtotal - $this->diskon_nominal);
        $ppn = round(round($setelahDiskon * $this->ppn / 100, 2) * $porsi, 2);
        $ongkir = round($this->ongkos_kirim * $porsi, 2);

        // Nilai barang diambil dari sisa total PO, bukan dihitung dari harga,
        // karena harga tersimpan 2 desimal dan bisa berbeda beberapa sen.
        return [
            'barang' => round(round($this->total * $porsi, 2) - $ppn - $ongkir, 2),
            'ppn' => $ppn,
            'ongkir' => $ongkir,
        ];
    }

    /**
     * Total yang sudah dibayar untuk sebuah PO, sebagai subquery SQL.
     *
     * Sebagian pembayaran lama tidak punya baris di pembayaran_hutang_detail,
     * hanya purchase_order_id di headernya, jadi keduanya dijumlahkan.
     */
    public const SQL_TOTAL_DIBAYAR = '(
        COALESCE((SELECT SUM(phd.jumlah) FROM pembayaran_hutang_detail phd
            WHERE phd.purchase_order_id = purchase_order.id), 0)
        + COALESCE((SELECT SUM(ph.jumlah) FROM pembayaran_hutang ph
            WHERE ph.purchase_order_id = purchase_order.id
            AND NOT EXISTS (SELECT 1 FROM pembayaran_hutang_detail x WHERE x.pembayaran_hutang_id = ph.id)), 0)
    )';

    /** Nilai retur yang sudah selesai untuk sebuah PO, sebagai subquery SQL. */
    private const SQL_TOTAL_RETUR = "COALESCE((SELECT SUM(rpd.quantity * COALESCE((
            SELECT pod.harga FROM purchase_order_detail pod
            WHERE pod.po_id = purchase_order.id AND pod.produk_id = rpd.produk_id
            ORDER BY pod.id LIMIT 1), 0))
        FROM retur_pembelian rp JOIN retur_pembelian_detail rpd ON rpd.retur_id = rp.id
        WHERE rp.purchase_order_id = purchase_order.id AND rp.status = 'selesai'), 0)";

    /**
     * PO yang menimbulkan hutang: draft belum dipesan, dibatalkan tidak jadi.
     */
    public function scopeMenimbulkanHutang($query)
    {
        return $query->whereNotIn('purchase_order.status', ['draft', 'dibatalkan']);
    }

    /**
     * Tambahkan kolom total_pembayaran, total_retur, dan sisa_hutang.
     * Semua halaman hutang memakai rumus ini supaya angkanya selalu sama.
     */
    public function scopeDenganSisaHutang($query)
    {
        if (is_null($query->getQuery()->columns)) {
            $query->select('purchase_order.*');
        }

        return $query->selectRaw(self::SQL_TOTAL_DIBAYAR . ' as total_pembayaran')
            ->selectRaw(self::SQL_TOTAL_RETUR . ' as total_retur')
            ->selectRaw('purchase_order.total - ' . self::SQL_TOTAL_DIBAYAR . ' - ' . self::SQL_TOTAL_RETUR . ' as sisa_hutang');
    }

    /**
     * Total sisa hutang dari sekumpulan PO (default: semua PO yang menimbulkan
     * hutang). Kelebihan bayar di satu PO tidak mengurangi hutang PO lain.
     */
    public static function totalSisaHutang($query = null): float
    {
        $query = $query ? clone $query : static::query()->menimbulkanHutang();
        $perPo = $query->withoutEagerLoads()->select('purchase_order.id')->denganSisaHutang();

        return (float) \Illuminate\Support\Facades\DB::query()
            ->fromSub($perPo, 'hutang')
            ->where('sisa_hutang', '>', 0)
            ->sum('sisa_hutang');
    }

    /**
     * Rincian hutang PO ini.
     *
     * @return array{dibayar: float, retur: float, sisa: float}
     */
    public function rincianHutang(): array
    {
        $hasil = static::whereKey($this->id)->select('purchase_order.id')->denganSisaHutang()->first();

        return [
            'dibayar' => (float) $hasil->total_pembayaran,
            'retur' => (float) $hasil->total_retur,
            'sisa' => round($hasil->sisa_hutang, 2),
        ];
    }

    /**
     * Pembayaran untuk PO ini, terbaru dulu. Jumlahnya adalah bagian untuk PO
     * ini saja, karena satu pembayaran bisa melunasi beberapa PO.
     */
    public function daftarPembayaran()
    {
        $relasi = ['user', 'kas', 'rekeningBank'];

        $dariDetail = $this->pembayaranDetails()
            ->with(array_map(fn($nama) => "pembayaranHutang.{$nama}", $relasi))
            ->get()
            ->filter(fn($detail) => $detail->pembayaranHutang)
            ->map(function ($detail) {
                $pembayaran = clone $detail->pembayaranHutang;
                $pembayaran->jumlah = $detail->jumlah;
                $pembayaran->keterangan = $detail->catatan ?? $pembayaran->catatan;

                return $pembayaran;
            });

        $tanpaDetail = PembayaranHutang::with($relasi)
            ->where('purchase_order_id', $this->id)
            ->doesntHave('details')
            ->get()
            ->each(fn($pembayaran) => $pembayaran->keterangan = $pembayaran->catatan);

        return $dariDetail->toBase()->concat($tanpaDetail)->sortByDesc('created_at')->values();
    }
}
