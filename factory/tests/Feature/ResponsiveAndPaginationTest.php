<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResponsiveAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_shell_renders_mobile_drawer_and_search_controls(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        $this->get('/?page_name=dashboard')
            ->assertOk()
            ->assertSee('id="sidebarToggle"', false)
            ->assertSee('id="sidebarClose"', false)
            ->assertSee('id="sidebarBackdrop"', false)
            ->assertSee('id="mobileSearchOpen"', false)
            ->assertSee('id="mobileSearchClose"', false)
            ->assertSee('id="themeToggleDrawer"', false)
            ->assertSee('id="themeToggleMenu"', false)
            ->assertSee('class="mobile-list d-md-none"', false)
            ->assertSee('class="table-wrap d-none d-md-block"', false);
    }

    public function test_pagination_component_supports_per_page_switching_and_resets_page_on_change(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        $type = ProductType::create(['name' => 'Carton', 'active' => true]);
        for ($i = 1; $i <= 15; $i++) {
            Product::create([
                'product_code' => 'PRD-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'name' => 'Box Model ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'product_type_id' => $type->id,
                'product_type' => 'Carton',
                'status' => 'active',
                'active' => true,
            ]);
        }

        // Default page size 10 shows 1-10 of 15 and both desktop & mobile pagination bars
        $this->get('/?page_name=products')
            ->assertOk()
            ->assertSee('Showing <strong>1–10</strong> of <strong>15</strong>', false)
            ->assertSee('Page 1 of 2')
            ->assertSee('Rows per page')
            ->assertSee('Box Model 01')
            ->assertDontSee('Box Model 15');

        // Page 2 shows 11-15 of 15
        $this->get('/?page_name=products&page=2')
            ->assertOk()
            ->assertSee('Showing <strong>11–15</strong> of <strong>15</strong>', false)
            ->assertSee('Page 2 of 2')
            ->assertSee('Box Model 15')
            ->assertDontSee('Box Model 01');

        // Increasing per_page to 25 resets cleanly to 1-15 of 15
        $this->get('/?page_name=products&per_page=25')
            ->assertOk()
            ->assertSee('Showing <strong>1–15</strong> of <strong>15</strong>', false)
            ->assertSee('Box Model 01')
            ->assertSee('Box Model 15');
    }

    public function test_list_views_render_mobile_cards_and_reusable_pagination(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-0001',
            'name' => 'Mobile List Buyer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $supplierId = DB::table('suppliers')->insertGetId([
            'code' => 'SUP-0001',
            'name' => 'Mobile List Mill',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/orders', [
            'customer_id' => $customerId,
            'initial_payment' => '100.00',
            'payment_method' => 'Cash',
            'items' => [['product_type' => 'Carton Box', 'unit' => 'ft', 'quantity' => 2, 'unit_price' => '250.00']],
        ])->assertRedirect();

        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => today()->toDateString(),
            'description' => 'Kraft Sheets',
            'total' => '900.00',
            'initial_payment' => '300.00',
        ])->assertRedirect();

        $this->post('/expenses', [
            'spent_at' => now()->toDateTimeString(),
            'category' => 'Utilities',
            'description' => 'Electricity bill',
            'amount' => '1200.00',
            'method' => 'Cash',
        ])->assertRedirect();

        $emp = \App\Models\Employee::create([
            'employee_code' => 'EMP-0001',
            'name' => 'Mobile Worker',
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => '30000.00',
        ]);

        \App\Models\EmployeeAttendance::create([
            'employee_id' => $emp->id,
            'work_date' => today()->toDateString(),
            'status' => 'Present',
            'recorded_by' => $owner->id,
        ]);

        \App\Models\Payroll::create([
            'payroll_number' => 'PAY-2026-0001',
            'employee_id' => $emp->id,
            'period_type' => 'monthly',
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'base_salary' => '30000.00',
            'basic_pay' => '30000.00',
            'bonuses' => '0.00',
            'deductions' => '0.00',
            'net_pay' => '30000.00',
            'payment_status' => 'Unpaid',
        ]);

        foreach (['orders', 'production', 'customers', 'suppliers', 'purchases', 'transactions', 'expenses', 'users', 'audit', 'employees', 'payroll'] as $page) {
            $this->get('/?page_name=' . $page)
                ->assertOk()
                ->assertSee('soft-pagination-bar')
                ->assertSee('Rows per page');
        }

        foreach (['employees', 'attendance', 'payroll', 'departments', 'expenses'] as $kpiPage) {
            $this->get('/?page_name=' . $kpiPage)
                ->assertOk()
                ->assertSee('soft-kpi-grid')
                ->assertSee('soft-kpi-top')
                ->assertDontSee('col-6 col-md-');
        }

        $this->get('/?page_name=attendance&view=history')
            ->assertOk()
            ->assertSee('soft-pagination-bar')
            ->assertSee('Rows per page');
    }
}
