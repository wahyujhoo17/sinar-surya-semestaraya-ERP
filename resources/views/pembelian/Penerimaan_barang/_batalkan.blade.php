{{-- Tombol dan konfirmasi Batalkan Penerimaan. Butuh: $penerimaan, $kendalaBatal, $rincianBatal --}}
<div x-data="{ open: false, mengirim: false }" @keydown.escape.window="open = false">
    <button type="button" @click="open = true"
        class="inline-flex items-center px-4 py-2 rounded-lg border border-red-200 dark:border-red-800/60 bg-white dark:bg-gray-700 text-sm font-medium text-red-600 dark:text-red-400 shadow-sm hover:bg-red-50/80 dark:hover:bg-red-900/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors">
        Batalkan Penerimaan
    </button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
        aria-labelledby="judul-batalkan">
        <div class="flex min-h-screen items-center justify-center p-4">
            <div class="fixed inset-0 bg-gray-900/50" @click="open = false" aria-hidden="true"></div>

            <div
                class="relative w-full max-w-lg rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 shadow-xl">
                <h3 id="judul-batalkan" class="text-base font-semibold text-gray-900 dark:text-white">
                    Batalkan {{ $penerimaan->nomor }}
                </h3>

                @if ($kendalaBatal)
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Penerimaan ini belum bisa dibatalkan:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-gray-700 dark:text-gray-200">
                        @foreach ($kendalaBatal as $kendala)
                            <li>{{ $kendala }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="open = false"
                            class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                            Tutup
                        </button>
                    </div>
                @else
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Berikut yang akan berubah:</p>

                    @if ($rincianBatal['stok']->isNotEmpty())
                        <h4 class="mt-4 text-xs font-medium text-gray-600 dark:text-gray-300">
                            Stok dikeluarkan dari {{ $penerimaan->gudang->nama ?? 'gudang' }}
                        </h4>
                        <div class="mt-1 max-h-48 overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-700">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-gray-700/40 text-xs text-gray-500 dark:text-gray-400">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-medium">Barang</th>
                                        <th class="px-3 py-2 text-right font-medium">Keluar</th>
                                        <th class="px-3 py-2 text-right font-medium">Stok menjadi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-gray-700 dark:text-gray-200">
                                    @foreach ($rincianBatal['stok'] as $baris)
                                        <tr>
                                            <td class="px-3 py-2">{{ $baris['nama'] }}</td>
                                            <td class="px-3 py-2 text-right">{{ $baris['keluar'] }}</td>
                                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                                <span class="text-gray-400">{{ $baris['sebelum'] }} &rarr;</span>
                                                {{ $baris['sesudah'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($rincianBatal['jurnal']->isNotEmpty())
                        <h4 class="mt-4 text-xs font-medium text-gray-600 dark:text-gray-300">
                            Saldo akun dikurangi per hari ini
                        </h4>
                        <dl
                            class="mt-1 divide-y divide-gray-100 dark:divide-gray-700 rounded-lg border border-gray-200 dark:border-gray-700 text-sm text-gray-700 dark:text-gray-200">
                            @foreach ($rincianBatal['jurnal'] as $baris)
                                <div class="flex justify-between gap-4 px-3 py-2">
                                    <dt>{{ $baris['nama'] }}</dt>
                                    <dd class="whitespace-nowrap">Rp {{ number_format($baris['nilai'], 0, ',', '.') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                        Jumlah diterima di {{ $penerimaan->purchaseOrder->nomor }} juga dikembalikan. Data penerimaan
                        dan jurnal lama tetap tersimpan sebagai riwayat.
                    </p>
                    <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Pembatalan tidak dapat diurungkan.</p>

                    <form method="POST" action="{{ route('pembelian.penerimaan-barang.batalkan', $penerimaan->id) }}"
                        @submit="mengirim = true" class="mt-4">
                        @csrf
                        <label for="alasan-batal" class="block text-xs font-medium text-gray-600 dark:text-gray-300">
                            Alasan (opsional)
                        </label>
                        <input type="text" id="alasan-batal" name="alasan" maxlength="150"
                            class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">

                        <div class="mt-6 flex justify-end gap-2">
                            <button type="button" @click="open = false"
                                class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                                Kembali
                            </button>
                            <button type="submit" :disabled="mengirim"
                                class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-sm font-medium text-white shadow-sm disabled:opacity-60">
                                <span x-text="mengirim ? 'Memproses...' : 'Ya, Batalkan'">Ya, Batalkan</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
