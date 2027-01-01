<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class PosTestCase extends TestCase
{
    use RefreshDatabase;

    protected Branch $pusat;

    protected Branch $sokaraja;

    protected User $owner;

    protected User $kasir;

    protected Product $mie;

    protected Product $beras;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pusat = Branch::create([
            'code' => 'PST', 'name' => 'Cabang Pusat', 'is_active' => true,
        ]);
        $this->sokaraja = Branch::create([
            'code' => 'SKR', 'name' => 'Cabang Sokaraja', 'is_active' => true,
        ]);
        $this->owner = User::factory()->create([
            'name' => 'Owner', 'role' => 'owner', 'branch_id' => null,
        ]);
        $this->kasir = User::factory()->create([
            'name' => 'Kasir Pusat', 'role' => 'kasir',
            'branch_id' => $this->pusat->id,
        ]);

        $category = Category::create(['name' => 'Sembako']);
        $this->mie = Product::create([
            'category_id' => $category->id, 'sku' => 'BRG-011',
            'barcode' => '8991001011', 'name' => 'Mie Instan Goreng',
            'unit' => 'bungkus', 'purchase_price' => 2600,
            'selling_price' => 3500, 'min_stock' => 24, 'is_active' => true,
        ]);
        $this->beras = Product::create([
            'category_id' => $category->id, 'sku' => 'BRG-001',
            'name' => 'Beras Premium 5 kg', 'unit' => 'sak',
            'purchase_price' => 62000, 'selling_price' => 72000,
            'min_stock' => 5, 'is_active' => true,
        ]);

        BranchStock::create(['branch_id' => $this->pusat->id,
            'product_id' => $this->mie->id, 'quantity' => 100]);
        BranchStock::create(['branch_id' => $this->sokaraja->id,
            'product_id' => $this->mie->id, 'quantity' => 40]);
        BranchStock::create(['branch_id' => $this->pusat->id,
            'product_id' => $this->beras->id, 'quantity' => 10]);
        BranchStock::create(['branch_id' => $this->sokaraja->id,
            'product_id' => $this->beras->id, 'quantity' => 7]);
    }

    protected function openShift(int $openingCash = 200000): void
    {
        app(ShiftService::class)
            ->open($this->kasir, $this->pusat->id, $openingCash);
    }

    protected function stockAt(Branch $branch, Product $product): int
    {
        return (int) BranchStock::where('branch_id', $branch->id)
            ->where('product_id', $product->id)->value('quantity');
    }

    protected function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'branch_id' => $this->pusat->id,
            'items' => [$this->mie->id => 2],
            'discount_percent' => 0,
            'payment_method' => 'cash',
            'cash_received' => 50000,
            'idempotency_key' => 'test-key-'.uniqid(),
        ], $overrides);
    }
}
