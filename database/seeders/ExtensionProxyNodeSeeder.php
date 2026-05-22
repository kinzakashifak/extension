<?php

namespace Database\Seeders;

use App\Models\Extension\ExtensionProxyNode;
use Illuminate\Database\Seeder;

class ExtensionProxyNodeSeeder extends Seeder
{
    public function run(): void
    {
        $nodes = [
            ['slug' => 'london', 'label' => 'London', 'location' => 'United Kingdom', 'country_code' => 'GB', 'host' => '94.156.250.29', 'socks_port' => 1080, 'http_proxy_port' => 3128, 'sort_order' => 1],
            ['slug' => 'singapore', 'label' => 'Singapore', 'location' => 'Singapore', 'country_code' => 'SG', 'host' => '103.106.229.5', 'socks_port' => 1080, 'http_proxy_port' => 3128, 'sort_order' => 2],
            ['slug' => 'new-jersey', 'label' => 'New Jersey', 'location' => 'United States', 'country_code' => 'US', 'host' => '185.95.231.108', 'socks_port' => 58392, 'http_proxy_port' => 3128, 'sort_order' => 3],
            ['slug' => 'berlin', 'label' => 'Berlin', 'location' => 'Germany', 'country_code' => 'DE', 'host' => '168.222.244.94', 'socks_port' => 1080, 'http_proxy_port' => 3128, 'sort_order' => 4],
            ['slug' => 'paris', 'label' => 'Paris', 'location' => 'France', 'country_code' => 'FR', 'host' => '130.49.179.71', 'socks_port' => 1080, 'http_proxy_port' => 3128, 'sort_order' => 5],
        ];

        foreach ($nodes as $node) {
            ExtensionProxyNode::query()->updateOrCreate(
                ['slug' => $node['slug']],
                array_merge($node, ['status' => true, 'max_sessions' => 500])
            );
        }
    }
}
