<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Services\InvoiceService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    public function test_an_order_gives_a_pdf_invoice_with_shop_details(): void
    {
        $this->actingAsRole('Super Admin');
        $this->patchJson('/api/v1/settings', ['shop_address' => '12 Market Road', 'invoice_terms' => 'Collect within 30 days.'])
            ->assertOk()->assertJsonPath('data.shop_name', 'Skumar Tailors');
        $customer = Customer::factory()->create(['name' => 'Asha <b>Rao</b>']);
        $order = $this->postJson('/api/v1/orders', [
            'customer_id' => $customer->id, 'order_date' => '2026-01-02',
            'items' => [['garment' => 'Cap', 'quantity' => 3, 'unit_price' => '50000']],
            'advance' => ['amount' => '25000', 'method' => 'cash'],
        ])->assertCreated()->json('data');

        $response = $this->get("/api/v1/orders/{$order['id']}/invoice")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $html = view('invoices.order', app(InvoiceService::class)->data(Order::find($order['id'])))->render();
        $this->assertStringContainsString('INV-', $html);
        $this->assertStringContainsString('12 Market Road', $html);
        $this->assertStringContainsString('₹1,50,000.00', $html);
        $this->assertStringContainsString('₹1,25,000.00', $html);
        // Typed text is printed as text, never as markup.
        $this->assertStringContainsString('Asha &lt;b&gt;Rao', $html);
    }

    public function test_the_invoice_needs_permission_to_view_orders(): void
    {
        $this->actingAsRole('Staff');
        $this->get('/api/v1/orders/999999/invoice')->assertNotFound();
    }

    public function test_rupees_use_indian_grouping(): void
    {
        $this->assertSame(['₹0.00', '₹999.50', '₹1,000.00', '₹1,23,45,678.00'],
            array_map(Money::rupees(...), [0, 99950, 100000, 1234567800]));
    }
}
