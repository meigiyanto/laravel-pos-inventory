<?php

namespace Tests\Feature;

use App\Models\Shift;
use App\Models\StockMovement;

class ShiftAndStockTest extends PosTestCase
{
    public function test_closing_shift_calculates_cash_difference(): void
    {
        $this->openShift(200000);

        // Penjualan tunai Rp7.000 dan QRIS Rp72.000 (tidak masuk laci).
        $this->actingAs($this->kasir)->post(route('pos.checkout'),
            $this->checkoutPayload(['cash_received' => 10000]));
        $this->actingAs($this->kasir)->post(route('pos.checkout'),
            $this->checkoutPayload([
                'items' => [$this->beras->id => 1],
                'payment_method' => 'qris', 'cash_received' => null,
            ]));

        $shift = $this->kasir->openShift();
        $this->assertSame(207000, $shift->expectedCash());
        $this->assertSame(72000, $shift->qrisTotal());

        // Kas fisik terhitung Rp205.000 -> kurang Rp2.000.
        $this->actingAs($this->kasir)
            ->post(route('shifts.close', $shift),
                ['closing_cash_counted' => 205000])
            ->assertSessionHasNoErrors();

        $shift->refresh();
        $this->assertNotNull($shift->closed_at);
        $this->assertSame(-2000, $shift->cash_difference);

        // Setelah shift ditutup, checkout ditolak lagi.
        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload())
            ->assertSessionHasErrors('shift');
    }

    public function test_cannot_open_second_shift_while_one_is_open(): void
    {
        $this->openShift();

        $this->actingAs($this->kasir)
            ->post(route('shifts.store'), [
                'branch_id' => $this->pusat->id, 'opening_cash' => 100000,
            ])
            ->assertSessionHasErrors('shift');

        $this->assertSame(1, Shift::whereNull('closed_at')->count());
    }

    public function test_transfer_moves_stock_and_records_two_movements(): void
    {
        $this->actingAs($this->owner)
            ->post(route('stock.transfer'), [
                'from_branch_id' => $this->pusat->id,
                'to_branch_id' => $this->sokaraja->id,
                'product_id' => $this->mie->id,
                'quantity' => 15,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(85, $this->stockAt($this->pusat, $this->mie));
        $this->assertSame(55, $this->stockAt($this->sokaraja, $this->mie));
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->pusat->id, 'type' => 'transfer_out',
            'quantity_change' => -15, 'stock_after' => 85,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->sokaraja->id, 'type' => 'transfer_in',
            'quantity_change' => 15, 'stock_after' => 55,
        ]);
    }

    public function test_transfer_beyond_stock_is_rejected_atomically(): void
    {
        $this->actingAs($this->owner)
            ->post(route('stock.transfer'), [
                'from_branch_id' => $this->sokaraja->id,
                'to_branch_id' => $this->pusat->id,
                'product_id' => $this->beras->id,
                'quantity' => 8, // stok Sokaraja hanya 7
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(10, $this->stockAt($this->pusat, $this->beras));
        $this->assertSame(7, $this->stockAt($this->sokaraja, $this->beras));
        $this->assertSame(0, StockMovement::count());
    }

    public function test_kasir_transfer_only_from_own_branch(): void
    {
        // Kasir mencoba mengirim dari Sokaraja ke Pusat; server memaksa
        // asal = Pusat sehingga asal = tujuan dan transfer ditolak.
        $this->actingAs($this->kasir)
            ->post(route('stock.transfer'), [
                'from_branch_id' => $this->sokaraja->id,
                'to_branch_id' => $this->pusat->id,
                'product_id' => $this->mie->id,
                'quantity' => 5,
            ])
            ->assertSessionHasErrors('to_branch_id');

        $this->assertSame(100, $this->stockAt($this->pusat, $this->mie));
        $this->assertSame(40, $this->stockAt($this->sokaraja, $this->mie));

        // Transfer sah kasir: dari cabangnya sendiri ke cabang lain.
        $this->actingAs($this->kasir)
            ->post(route('stock.transfer'), [
                'from_branch_id' => $this->pusat->id,
                'to_branch_id' => $this->sokaraja->id,
                'product_id' => $this->mie->id,
                'quantity' => 5,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame(95, $this->stockAt($this->pusat, $this->mie));
        $this->assertSame(45, $this->stockAt($this->sokaraja, $this->mie));
    }

    public function test_adjustment_requires_reason_and_sets_stock(): void
    {
        $this->actingAs($this->kasir)
            ->post(route('stock.adjust'), [
                'branch_id' => $this->pusat->id,
                'product_id' => $this->mie->id,
                'quantity' => 90,
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');
        $this->assertSame(100, $this->stockAt($this->pusat, $this->mie));

        $this->actingAs($this->kasir)
            ->post(route('stock.adjust'), [
                'branch_id' => $this->pusat->id,
                'product_id' => $this->mie->id,
                'quantity' => 90,
                'reason' => '10 bungkus rusak kena air',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(90, $this->stockAt($this->pusat, $this->mie));
        $this->assertDatabaseHas('stock_movements', [
            'type' => 'adjustment', 'quantity_change' => -10,
            'stock_after' => 90,
        ]);
    }

    public function test_restock_adds_stock_with_supplier_note(): void
    {
        $this->actingAs($this->kasir)
            ->post(route('stock.restock'), [
                'branch_id' => $this->sokaraja->id, // dimanipulasi
                'product_id' => $this->beras->id,
                'quantity' => 20,
                'supplier' => 'CV Sumber Makmur',
            ])
            ->assertSessionHasNoErrors();

        // Masuk ke cabang kasir sendiri, bukan cabang lain.
        $this->assertSame(30, $this->stockAt($this->pusat, $this->beras));
        $this->assertSame(7, $this->stockAt($this->sokaraja, $this->beras));
        $movement = StockMovement::where('type', 'restock')->firstOrFail();
        $this->assertStringContainsString('CV Sumber Makmur', $movement->note);
    }
}
