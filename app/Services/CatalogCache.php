<?php

namespace App\Services;

use Closure;
use DateInterval;
use DateTimeInterface;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;

/**
 * Versioned cache for public catalog data. Works on every cache driver (file, database, array) because it
 * needs no cache tags: each cached entry's key contains the current catalog version, and invalidate()
 * just switches to a new version. Old entries are never read again and expire by their own TTL.
 *
 * The admin calls invalidate() after every successful catalog save, delete and restore
 * (the App\Actions\Admin\Catalog\Save* actions, DeleteCatalogRecord and RestoreProduct).
 *
 * How Stage 4 (public catalog) must use it:
 * - Cache catalog queries only through remember() (or build the key with key()), never with Cache::remember()
 *   directly, so the key carries the version: `$catalogCache->remember('solutions:uz:'.$filterHash, 3600, fn () => ...)`.
 * - Always pass a finite TTL. Entries of old versions are only removed when they expire, so rememberForever-style
 *   caching would make the file/database store grow on every admin save.
 * - Put everything that changes the result into the name (locale, normalized filters, page), and cache plain
 *   arrays/ids or models that serialize cleanly.
 * - Any new code that changes catalog data outside these actions (seeders, imports, commands) must call invalidate().
 */
class CatalogCache
{
    public const VERSION_KEY = 'catalog:version';

    public function __construct(private Repository $cache) {}

    /**
     * The current version token. A random string instead of a counter: if the version entry is ever evicted,
     * the new token can't collide with an old one and bring stale entries back.
     */
    public function version(): string
    {
        $version = $this->cache->get(self::VERSION_KEY);

        if (is_string($version) && $version !== '') {
            return $version;
        }

        $version = Str::random(16);

        // add() keeps a token another request may have just written.
        $this->cache->add(self::VERSION_KEY, $version, now()->addYears(5));

        return (string) $this->cache->get(self::VERSION_KEY, $version);
    }

    /**
     * Cache key for a catalog entry in the current version, e.g. key('solutions:uz') => "catalog:{version}:solutions:uz".
     */
    public function key(string $name): string
    {
        return 'catalog:'.$this->version().':'.$name;
    }

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public function remember(string $name, DateTimeInterface|DateInterval|int $ttl, Closure $callback): mixed
    {
        return $this->cache->remember($this->key($name), $ttl, $callback);
    }

    /**
     * Makes every cached catalog entry stale at once.
     */
    public function invalidate(): void
    {
        $this->cache->put(self::VERSION_KEY, Str::random(16), now()->addYears(5));
    }
}
