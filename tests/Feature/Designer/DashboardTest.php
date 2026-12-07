<?php

namespace Tests\Feature\Designer;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        $id = uniqid();

        return User::create([
            'username'  => $role . $id,
            'email'     => $role . $id . '@example.test',
            'full_name' => 'Test ' . $role,
            'phone'     => '081234567890',
            'role'      => $role,
            'password'  => bcrypt('password'),
        ]);
    }

    private function createOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_code'  => 'ORD-' . strtoupper(uniqid()),
            'customer_id' => $this->createUser('customer')->id,
            'product_id'  => Product::create(['name' => 'Produk ' . uniqid(), 'description' => 'x', 'is_active' => true])->id,
            'unit_price'  => 100000,
            'quantity'    => 1,
            'total_price' => 100000,
            'status'      => Order::STATUS_WAITING_DESIGNER,
            'deadline'    => now()->addDays(7),
            'brief_note'  => 'Brief test',
        ], $overrides));
    }

    public function test_tamu_diarahkan_ke_login_sesuai_area(): void
    {
        $this->get('/designer/dashboard')->assertRedirect(route('staff.login'));
        $this->get('/customer/pesanan')->assertRedirect(route('login'));
    }

    public function test_modal_ketentuan_tidak_keluar_sebelum_doctype(): void
    {
        $html = $this->actingAs($this->createUser('designer'))
            ->get(route('designer.dashboard'))->assertOk()->getContent();

        $this->assertStringStartsWith('<!DOCTYPE', ltrim($html));
        $this->assertStringContainsString('designer_tos', $html);
    }

    public function test_order_belum_dibayar_tidak_masuk_job_pool(): void
    {
        $designer = $this->createUser('designer');
        $this->createOrder();
        $belumBayar = $this->createOrder(['status' => Order::STATUS_PENDING]);

        $this->actingAs($designer)->get(route('designer.dashboard'))
            ->assertViewHas('statistik', fn ($s) => $s['order_baru'] === 1)
            ->assertDontSee($belumBayar->order_code);

        $this->post(route('designer.job-pool.ambil', $belumBayar->id))->assertNotFound();
        $this->assertNull($belumBayar->fresh()->designer_id);
    }

    public function test_status_order_aktif_menghitung_semua_order(): void
    {
        $designer = $this->createUser('designer');
        foreach (range(1, 4) as $i) {
            $this->createOrder(['designer_id' => $designer->id, 'status' => Order::STATUS_IN_PROGRESS]);
        }

        $this->actingAs($designer)->get(route('designer.dashboard'))
            ->assertViewHas('statusBreakdown', fn ($s) => $s['in_progress'] === 4)
            ->assertViewHas('orderAktif', fn ($o) => $o->count() === 3);
    }
}
