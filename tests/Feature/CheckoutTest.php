<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\StockMovement;

class CheckoutTest extends PosTestCase
{
    public function test_checkout_reduces_correct_branch_stock_and_records_movement(): void
    {
        $this->openShift();

        $response = $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload([
                'items' => [$this->mie->id => 3, $this->beras->id => 1],
                'cash_received' => 100000,
            ]));

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.receipt', $sale));
        $this->assertSame(97, $this->stockAt($this->pusat, $this->mie));
        $this->assertSame(9, $this->stockAt($this->pusat, $this->beras));
        // Stok cabang lain tidak tersentuh.
        $this->assertSame(40, $this->stockAt($this->sokaraja, $this->mie));
        $this->assertSame(7, $this->stockAt($this->sokaraja, $this->beras));

        $this->assertSame(3 * 3500 + 72000, $sale->total);
        $this->assertSame(100000 - $sale->total, $sale->change_amount);
        $this->assertStringStartsWith('INV-PST-', $sale->invoice_no);
        $this->assertSame($this->kasir->openShift()->id, $sale->shift_id);

        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $this->pusat->id,
            'product_id' => $this->mie->id,
            'type' => 'sale',
            'quantity_change' => -3,
            'stock_after' => 97,
            'reference_type' => 'sale',
            'reference_id' => $sale->id,
        ]);
    }

    public function test_oversell_is_rejected_atomically(): void
    {
        $this->openShift();

        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload([
                // Mie cukup, beras kurang (stok 10, minta 11).
                'items' => [$this->mie->id => 2, $this->beras->id => 11],
                'cash_received' => 1000000,
            ]))
            ->assertSessionHasErrors('items');

        // Tidak ada perubahan sebagian.
        $this->assertSame(0, Sale::count());
        $this->assertSame(100, $this->stockAt($this->pusat, $this->mie));
        $this->assertSame(10, $this->stockAt($this->pusat, $this->beras));
        $this->assertSame(0, StockMovement::where('type', 'sale')->count());
    }

    public function test_double_submit_with_same_idempotency_key_creates_one_sale(): void
    {
        $this->openShift();
        $payload = $this->checkoutPayload(['idempotency_key' => 'klik-ganda-1']);

        $this->actingAs($this->kasir)->post(route('pos.checkout'), $payload);
        $this->actingAs($this->kasir)->post(route('pos.checkout'), $payload);

        $this->assertSame(1, Sale::count());
        $this->assertSame(98, $this->stockAt($this->pusat, $this->mie));
    }

    public function test_checkout_without_open_shift_is_rejected_for_kasir(): void
    {
        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload())
            ->assertSessionHasErrors('shift');

        $this->assertSame(0, Sale::count());
        $this->assertSame(100, $this->stockAt($this->pusat, $this->mie));
    }

    public function test_owner_can_checkout_without_shift(): void
    {
        $this->actingAs($this->owner)
            ->post(route('pos.checkout'), $this->checkoutPayload([
                'branch_id' => $this->sokaraja->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(38, $this->stockAt($this->sokaraja, $this->mie));
        $this->assertNull(Sale::firstOrFail()->shift_id);
    }

    public function test_kasir_cannot_sell_other_branch_stock(): void
    {
        $this->openShift();

        // Form dimanipulasi ke cabang lain: server tetap memakai cabang kasir.
        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload([
                'branch_id' => $this->sokaraja->id,
            ]))
            ->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $this->assertSame($this->pusat->id, $sale->branch_id);
        $this->assertSame(98, $this->stockAt($this->pusat, $this->mie));
        $this->assertSame(40, $this->stockAt($this->sokaraja, $this->mie));
    }

    public function test_discount_percent_and_qris_manual_are_recorded(): void
    {
        $this->openShift();

        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload([
                'items' => [$this->beras->id => 1],
                'discount_percent' => 10,
                'payment_method' => 'qris',
                'cash_received' => null,
            ]))
            ->assertSessionHasNoErrors();

        $sale = Sale::firstOrFail();
        $this->assertSame(72000, $sale->subtotal);
        $this->assertSame(7200, $sale->discount_amount);
        $this->assertSame(64800, $sale->total);
        $this->assertSame('qris', $sale->payment_method);
        $this->assertNull($sale->cash_received);
        $this->assertNull($sale->change_amount);
    }

    public function test_insufficient_cash_is_rejected(): void
    {
        $this->openShift();

        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload([
                'items' => [$this->beras->id => 1],
                'cash_received' => 50000,
            ]))
            ->assertSessionHasErrors('cash_received');

        $this->assertSame(0, Sale::count());
        $this->assertSame(10, $this->stockAt($this->pusat, $this->beras));
    }

    public function test_void_by_owner_restores_stock_and_kasir_cannot_void(): void
    {
        $this->openShift();
        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload([
                'items' => [$this->mie->id => 4],
            ]));
        $sale = Sale::firstOrFail();
        $this->assertSame(96, $this->stockAt($this->pusat, $this->mie));

        // Kasir tidak bisa void.
        $this->actingAs($this->kasir)
            ->post(route('sales.void', $sale), ['void_reason' => 'coba'])
            ->assertForbidden();
        $this->assertSame(96, $this->stockAt($this->pusat, $this->mie));

        // Owner void tanpa alasan ditolak.
        $this->actingAs($this->owner)
            ->post(route('sales.void', $sale), ['void_reason' => ''])
            ->assertSessionHasErrors('void_reason');

        // Owner void dengan alasan: stok kembali + movement tercatat.
        $this->actingAs($this->owner)
            ->post(route('sales.void', $sale),
                ['void_reason' => 'Pelanggan batal'])
            ->assertSessionHasNoErrors();

        $sale->refresh();
        $this->assertTrue($sale->isVoided());
        $this->assertSame($this->owner->id, $sale->voided_by);
        $this->assertSame('Pelanggan batal', $sale->void_reason);
        $this->assertSame(100, $this->stockAt($this->pusat, $this->mie));
        $this->assertDatabaseHas('stock_movements', [
            'type' => 'void', 'quantity_change' => 4, 'stock_after' => 100,
            'reference_id' => $sale->id,
        ]);

        // Void kedua kali ditolak.
        $this->actingAs($this->owner)
            ->post(route('sales.void', $sale), ['void_reason' => 'lagi'])
            ->assertSessionHasErrors('void');
        $this->assertSame(100, $this->stockAt($this->pusat, $this->mie));
    }
}
