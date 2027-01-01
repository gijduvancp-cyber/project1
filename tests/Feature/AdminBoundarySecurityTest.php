<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminBoundarySecurityTest extends TestCase
{
    public function test_cashier_cannot_open_management_urls_or_post_operations(): void
    {
        $cashier = User::factory()->create(['password' => 'Synthetic-Only-Strong-42!']);
        $cashier->assignRole('cashier');
        $this->actingAs($cashier, 'web');

        $this->get('/admin/sales/create')->assertOk();
        foreach ([
            '/admin/catalog/products', '/admin/catalog/categories', '/admin/catalog/brands',
            '/admin/catalog/colors', '/admin/catalog/sizes', '/admin/inventory/stock-receipts',
            '/admin/inventory/suppliers', '/admin/stock-balances', '/admin/web-orders',
            '/admin/returns', '/admin/finance/payments', '/admin/management-reports',
            '/admin/customers', '/admin/staff',
        ] as $url) {
            $this->get($url)->assertForbidden();
        }

        foreach (['staff', 'settings', 'stock', 'settlements', 'expenses', 'audit'] as $section) {
            $this->get('/admin/store-operations/'.$section)->assertForbidden();
            if ($section !== 'audit') {
                $this->post('/admin/store-operations/'.$section, ['action' => 'create'])->assertForbidden();
            }
        }
    }
}
