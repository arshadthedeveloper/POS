<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\User;
use App\Modules\Tenancy\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::firstOrCreate(
            ['subdomain' => 'demo'],
            [
                'uuid'     => Str::uuid(),
                'name'     => 'Demo Café',
                'status'   => 'active',
                'country'  => 'US',
                'currency' => 'USD',
                'timezone' => 'America/New_York',
                'locale'   => 'en',
            ],
        );

        app(TenantManager::class)->setCurrent($tenant);

        // Default outlet + warehouse + register
        $outletId = DB::connection('tenant')->table('outlets')->insertGetId([
            'tenant_id'   => $tenant->id,
            'name'        => 'Main',
            'currency'    => 'USD',
            'timezone'    => 'America/New_York',
            'is_default'  => true,
            'created_at'  => now(),
            'updated_at'  => now(),
            'next_order_number' => 1,
        ]);

        $warehouseId = DB::connection('tenant')->table('warehouses')->insertGetId([
            'tenant_id'  => $tenant->id,
            'outlet_id'  => $outletId,
            'name'       => 'Main Warehouse',
            'type'       => 'main',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::connection('tenant')->table('outlets')->where('id', $outletId)
            ->update(['default_warehouse_id' => $warehouseId]);

        DB::connection('tenant')->table('registers')->insert([
            'tenant_id'  => $tenant->id,
            'outlet_id'  => $outletId,
            'name'       => 'Register 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Owner user
        $owner = User::firstOrCreate(
            ['email' => 'owner@demo.test'],
            [
                'tenant_id' => $tenant->id,
                'name'      => 'Demo Owner',
                'password'  => Hash::make('password'),
                'status'    => 'active',
                'locale'    => 'en',
                'timezone'  => 'America/New_York',
            ],
        );

        app(TenantManager::class)->forget();

        $this->command->info("Demo tenant created → http://demo.mypos.test  (owner@demo.test / password)");
    }
}
