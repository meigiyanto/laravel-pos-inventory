<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;

class AccessAndReportTest extends PosTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('pos.index'))->assertRedirect(route('login'));
    }

    public function test_login_with_email_and_password(): void
    {
        $this->post(route('login'), [
            'email' => $this->owner->email, 'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_kasir_cannot_access_owner_pages(): void
    {
        $this->actingAs($this->kasir)->get(route('branches.index'))
            ->assertForbidden();
        $this->actingAs($this->kasir)->get(route('categories.index'))
            ->assertForbidden();
        $this->actingAs($this->kasir)->get(route('products.create'))
            ->assertForbidden();
        $this->actingAs($this->kasir)
            ->post(route('products.store'), [
                'sku' => 'X-1', 'name' => 'X', 'unit' => 'pcs',
                'purchase_price' => 1, 'selling_price' => 2, 'min_stock' => 1,
            ])->assertForbidden();
    }

    public function test_kasir_cannot_view_other_branch_sale(): void
    {
        $this->actingAs($this->owner)->post(route('pos.checkout'),
            $this->checkoutPayload(['branch_id' => $this->sokaraja->id]));
        $sale = Sale::firstOrFail();

        $this->actingAs($this->kasir)->get(route('sales.show', $sale))
            ->assertForbidden();
        $this->actingAs($this->kasir)->get(route('sales.receipt', $sale))
            ->assertForbidden();
        $this->actingAs($this->owner)->get(route('sales.show', $sale))
            ->assertOk();
    }

    public function test_main_pages_render_for_owner_and_kasir(): void
    {
        $this->openShift();
        foreach (['dashboard', 'pos.index', 'sales.index', 'shifts.index',
            'stock.index', 'stock.movements', 'products.index',
            'reports.sales'] as $route) {
            $this->actingAs($this->owner)->get(route($route))->assertOk();
            $this->actingAs($this->kasir)->get(route($route))->assertOk();
        }
        foreach (['branches.index', 'categories.index'] as $route) {
            $this->actingAs($this->owner)->get(route($route))->assertOk();
        }
    }

    public function test_sales_report_csv_export(): void
    {
        $this->openShift();
        $this->actingAs($this->kasir)
            ->post(route('pos.checkout'), $this->checkoutPayload());

        $response = $this->actingAs($this->owner)
            ->get(route('reports.sales.export', [
                'from' => today()->toDateString(),
                'to' => today()->toDateString(),
            ]));
        $response->assertOk();
        $csv = $response->streamedContent();
        $header = strtok(str_replace('"', '', ltrim($csv, "\xEF\xBB\xBF")), "\n");
        $this->assertSame(
            'Tanggal;No Invoice;Cabang;Kasir;Metode Bayar;Subtotal;'
            .'Diskon Persen;Diskon Rupiah;Total;Status', trim($header));
        $this->assertStringContainsString('INV-PST-', $csv);
        $this->assertStringContainsString('7000', $csv);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed();
        $counts = [
            Branch::count(), User::count(), Product::count(), Sale::count(),
        ];
        $this->seed();
        $this->assertSame($counts, [
            Branch::count(), User::count(), Product::count(), Sale::count(),
        ]);
        // Cabang demo memakai kode yang sama dengan setUp (PST/SKR),
        // jadi updateOrCreate memakainya ulang: tetap 2 cabang.
        $this->assertSame(2, Branch::count());
        $this->assertSame(3, Sale::where('idempotency_key', 'like',
            'demo-seed-%')->count());
    }
}
