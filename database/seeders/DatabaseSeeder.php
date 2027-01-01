<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\ShiftService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo toko kelontong/minimarket kecil.
 * Idempoten: dijalankan dua kali tidak menggandakan data demo.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pusat = Branch::updateOrCreate(['code' => 'PST'], [
            'name' => 'Cabang Pusat',
            'address' => 'Jl. Merdeka No. 1, Purwokerto',
            'phone' => '0281-000001',
            'is_active' => true,
        ]);
        $sokaraja = Branch::updateOrCreate(['code' => 'SKR'], [
            'name' => 'Cabang Sokaraja',
            'address' => 'Jl. Raya Sokaraja No. 25, Banyumas',
            'phone' => '0281-000002',
            'is_active' => true,
        ]);

        $owner = User::updateOrCreate(['email' => 'owner@demo.test'], [
            'name' => 'Pemilik Toko',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'branch_id' => null,
        ]);
        $kasirPusat = User::updateOrCreate(['email' => 'kasir.pusat@demo.test'], [
            'name' => 'Sari (Kasir Pusat)',
            'password' => Hash::make('password'),
            'role' => 'kasir',
            'branch_id' => $pusat->id,
        ]);
        User::updateOrCreate(['email' => 'kasir.sokaraja@demo.test'], [
            'name' => 'Budi (Kasir Sokaraja)',
            'password' => Hash::make('password'),
            'role' => 'kasir',
            'branch_id' => $sokaraja->id,
        ]);

        $categories = collect(['Sembako', 'Minuman', 'Makanan Ringan',
            'Kebutuhan Rumah', 'Perawatan'])
            ->mapWithKeys(fn ($name) => [
                $name => Category::firstOrCreate(['name' => $name]),
            ]);

        // sku, barcode, nama, kategori, satuan, harga beli, harga jual,
        // stok minimum, stok Pusat, stok Sokaraja
        $rows = [
            ['BRG-001', '8991001001', 'Beras Premium 5 kg', 'Sembako', 'sak', 62000, 72000, 5, 24, 15],
            ['BRG-002', '8991001002', 'Minyak Goreng 2 L', 'Sembako', 'botol', 34000, 39500, 6, 30, 18],
            ['BRG-003', '8991001003', 'Gula Pasir 1 kg', 'Sembako', 'kg', 13500, 16500, 8, 40, 25],
            ['BRG-004', '8991001004', 'Telur Ayam 10 butir', 'Sembako', 'pack', 21000, 26000, 5, 4, 12],
            ['BRG-005', '8991001005', 'Tepung Terigu 1 kg', 'Sembako', 'kg', 9500, 12500, 6, 20, 10],
            ['BRG-006', '8991001006', 'Kecap Manis 600 ml', 'Sembako', 'botol', 18500, 22500, 5, 16, 9],
            ['BRG-007', '8991001007', 'Air Mineral 600 ml', 'Minuman', 'botol', 2500, 4000, 24, 96, 72],
            ['BRG-008', '8991001008', 'Susu UHT Cokelat 1 L', 'Minuman', 'kotak', 15500, 19500, 8, 28, 14],
            ['BRG-009', '8991001009', 'Kopi Sachet (renceng 10)', 'Minuman', 'renceng', 11000, 14000, 6, 35, 20],
            ['BRG-010', '8991001010', 'Teh Celup isi 25', 'Minuman', 'kotak', 5200, 7500, 6, 22, 3],
            ['BRG-011', '8991001011', 'Mie Instan Goreng', 'Makanan Ringan', 'bungkus', 2600, 3500, 24, 120, 80],
            ['BRG-012', '8991001012', 'Mie Instan Kuah Soto', 'Makanan Ringan', 'bungkus', 2600, 3500, 24, 90, 65],
            ['BRG-013', '8991001013', 'Biskuit Kelapa 300 g', 'Makanan Ringan', 'bungkus', 7800, 10500, 8, 26, 17],
            ['BRG-014', '8991001014', 'Roti Tawar Kupas', 'Makanan Ringan', 'bungkus', 12500, 16000, 4, 10, 6],
            ['BRG-015', '8991001015', 'Deterjen Bubuk 800 g', 'Kebutuhan Rumah', 'bungkus', 16500, 21000, 6, 19, 11],
            ['BRG-016', '8991001016', 'Tisu Wajah 250 lembar', 'Kebutuhan Rumah', 'pack', 9800, 13500, 8, 32, 21],
            ['BRG-017', '8991001017', 'Sabun Mandi Batang', 'Perawatan', 'batang', 3200, 5000, 12, 48, 36],
            ['BRG-018', '8991001018', 'Sampo Sachet (renceng 12)', 'Perawatan', 'renceng', 9000, 12000, 6, 5, 14],
        ];

        $products = [];
        foreach ($rows as $r) {
            $product = Product::updateOrCreate(['sku' => $r[0]], [
                'barcode' => $r[1],
                'name' => $r[2],
                'category_id' => $categories[$r[3]]->id,
                'unit' => $r[4],
                'purchase_price' => $r[5],
                'selling_price' => $r[6],
                'min_stock' => $r[7],
                'is_active' => true,
            ]);
            $products[$r[0]] = $product;

            foreach ([[$pusat, $r[8]], [$sokaraja, $r[9]]] as [$branch, $qty]) {
                $stock = BranchStock::firstOrCreate(
                    ['branch_id' => $branch->id, 'product_id' => $product->id],
                    ['quantity' => $qty]
                );
                if ($stock->wasRecentlyCreated && $qty > 0) {
                    StockMovement::create([
                        'branch_id' => $branch->id,
                        'product_id' => $product->id,
                        'user_id' => $owner->id,
                        'type' => 'initial',
                        'quantity_change' => $qty,
                        'stock_after' => $qty,
                        'note' => 'Stok awal data demo',
                    ]);
                }
            }
        }

        // Transaksi contoh lewat jalur checkout yang sama dengan kasir.
        // Kunci idempotensi tetap membuat seed ulang tidak menggandakan.
        $shifts = app(ShiftService::class);
        if (! $kasirPusat->openShift()) {
            $shifts->open($kasirPusat, $pusat->id, 200000);
        }

        $checkout = app(CheckoutService::class);
        $checkout->checkout($kasirPusat, $pusat->id, [
            $products['BRG-011']->id => 5,
            $products['BRG-007']->id => 2,
            $products['BRG-009']->id => 1,
        ], 0, 'cash', 50000, 'demo-seed-sale-1');

        $checkout->checkout($kasirPusat, $pusat->id, [
            $products['BRG-001']->id => 1,
            $products['BRG-002']->id => 1,
            $products['BRG-003']->id => 2,
        ], 5, 'qris', null, 'demo-seed-sale-2');

        $checkout->checkout($kasirPusat, $pusat->id, [
            $products['BRG-008']->id => 2,
            $products['BRG-014']->id => 1,
            $products['BRG-017']->id => 3,
        ], 0, 'cash', 100000, 'demo-seed-sale-3');
    }
}
