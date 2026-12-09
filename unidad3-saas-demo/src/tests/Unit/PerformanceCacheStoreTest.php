<?php

namespace Tests\Unit;

use App\Support\PerformanceCache;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RedisStore;
use Tests\TestCase;

class PerformanceCacheStoreTest extends TestCase
{
    public function test_uses_configured_redis_store(): void
    {
        config(['cache.default' => 'redis']);

        $store = PerformanceCache::listingStore()->getStore();

        $this->assertInstanceOf(RedisStore::class, $store);
    }

    public function test_falls_back_to_array_in_testing_for_untaggable_store(): void
    {
        config(['cache.default' => 'database']);

        $store = PerformanceCache::listingStore()->getStore();

        $this->assertInstanceOf(ArrayStore::class, $store);
    }

    public function test_rejects_untaggable_store_outside_testing(): void
    {
        config(['cache.default' => 'database']);
        $this->app['env'] = 'production';

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('does not support tags');

            PerformanceCache::listingStore();
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
