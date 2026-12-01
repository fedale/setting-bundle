<?php

namespace Fedale\SettingBundle\Scoped\Store;

use Fedale\SettingBundle\Scoped\StoredScopedSetting;

/**
 * A scoped store that can also list what it holds: what ScopedSettingsAdmin needs. Optional: a
 * store implementing only ScopedStoreInterface keeps working, without the listing.
 */
interface ListableScopedStoreInterface extends ScopedStoreInterface
{
    /** Whether all() can list; a decorator answers for the store it wraps. */
    public function supportsListing(): bool;

    /**
     * Every value stored, of a tenant and of a namespace when given, by tenant, namespace, level,
     * scope id and key.
     *
     * @return list<StoredScopedSetting>
     */
    public function all(?int $tenantId = null, ?string $namespace = null): array;
}
