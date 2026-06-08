<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug'           => 'starter',
                'name'           => 'Starter',
                'description'    => '1 outlet, 3 users — for solo merchants',
                'price_monthly'  => 19,
                'price_yearly'   => 190,
                'currency'       => 'USD',
                'trial_days'     => 14,
                'features'       => [
                    'limits.outlets' => '1',
                    'limits.users'   => '3',
                    'limits.products'=> '1000',
                    'modules.kds'    => 'false',
                    'modules.website'=> 'false',
                    'reports.advanced' => 'false',
                ],
            ],
            [
                'slug'           => 'growth',
                'name'           => 'Growth',
                'description'    => '3 outlets, 10 users — for growing businesses',
                'price_monthly'  => 49,
                'price_yearly'   => 490,
                'currency'       => 'USD',
                'trial_days'     => 14,
                'features'       => [
                    'limits.outlets' => '3',
                    'limits.users'   => '10',
                    'limits.products'=> '10000',
                    'modules.kds'    => 'true',
                    'modules.website'=> 'true',
                    'reports.advanced' => 'true',
                ],
            ],
            [
                'slug'           => 'enterprise',
                'name'           => 'Enterprise',
                'description'    => 'Unlimited outlets and users — white-label, SSO, priority support',
                'price_monthly'  => 149,
                'price_yearly'   => 1490,
                'currency'       => 'USD',
                'trial_days'     => 14,
                'features'       => [
                    'limits.outlets' => 'unlimited',
                    'limits.users'   => 'unlimited',
                    'limits.products'=> 'unlimited',
                    'modules.kds'    => 'true',
                    'modules.website'=> 'true',
                    'reports.advanced' => 'true',
                    'sso.saml'       => 'true',
                    'support.priority' => 'true',
                ],
            ],
        ];

        foreach ($plans as $i => $p) {
            $features = $p['features'];
            unset($p['features']);
            $planId = DB::connection('landlord')->table('plans')->updateOrInsert(
                ['slug' => $p['slug']],
                array_merge($p, ['sort_order' => $i, 'is_public' => true, 'updated_at' => now(), 'created_at' => now()]),
            );

            $id = DB::connection('landlord')->table('plans')->where('slug', $p['slug'])->value('id');

            DB::connection('landlord')->table('plan_features')->where('plan_id', $id)->delete();
            foreach ($features as $key => $value) {
                DB::connection('landlord')->table('plan_features')->insert([
                    'plan_id'    => $id,
                    'key'        => $key,
                    'value'      => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
