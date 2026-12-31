<?php

namespace App\Traits;

use App\Enums\CacheGroupEnum;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Groups cache entries so a whole group can be invalidated at once without
 * relying on cache tags, which the default `database` store does not support.
 *
 * Every key carries the current version of its group. Flushing a group bumps
 * that version, which orphans the previous keys and lets them fall off on
 * their own TTL.
 */
trait WithVersionedCache
{
    /**
     * Current version number of a cache group.
     */
    protected function cacheGroupVersion(CacheGroupEnum $group): int
    {
        $hasRequest = app()->bound('request');

        if ($hasRequest) {
            /** @var array<string, int> $versions */
            $versions = request()->attributes->get('_cache_versions', []);

            if (isset($versions[$group->value])) {
                return $versions[$group->value];
            }
        }

        $version = (int) Cache::rememberForever($this->cacheVersionKey($group), fn () => 1);

        if ($hasRequest) {
            /** @var array<string, int> $versions */
            $versions = request()->attributes->get('_cache_versions', []);
            $versions[$group->value] = $version;
            request()->attributes->set('_cache_versions', $versions);
        }

        return $version;
    }

    /**
     * Build a cache key scoped to the current version of its group.
     */
    protected function versionedCacheKey(CacheGroupEnum $group, string $key): string
    {
        return "{$group->value}:{$key}:v{$this->cacheGroupVersion($group)}";
    }

    /**
     * Remember a value within a cache group, serving it stale while it refreshes.
     *
     * @param  array{0: int, 1: int}  $duration  Seconds the value stays fresh, then how long it may be served stale.
     */
    protected function flexibleVersioned(CacheGroupEnum $group, string $key, array $duration, Closure $callback): mixed
    {
        return Cache::flexible($this->versionedCacheKey($group, $key), $duration, $callback);
    }

    /**
     * Remember a value within a cache group using a single fast cache lookup.
     */
    protected function rememberVersioned(CacheGroupEnum $group, string $key, int $ttl, Closure $callback): mixed
    {
        return Cache::remember($this->versionedCacheKey($group, $key), $ttl, $callback);
    }

    /**
     * Invalidate every cache entry belonging to the given groups.
     */
    protected function flushCacheGroup(CacheGroupEnum ...$groups): void
    {
        $hasRequest = app()->bound('request');
        /** @var array<string, int> $versions */
        $versions = $hasRequest ? request()->attributes->get('_cache_versions', []) : [];

        foreach ($groups as $group) {
            $versionKey = $this->cacheVersionKey($group);

            if (Cache::increment($versionKey) === false) {
                Cache::forever($versionKey, 1);
            }

            unset($versions[$group->value]);
        }

        if ($hasRequest) {
            request()->attributes->set('_cache_versions', $versions);
        }
    }

    private function cacheVersionKey(CacheGroupEnum $group): string
    {
        return "cache:version:{$group->value}";
    }
}
