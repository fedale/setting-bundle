<?php

namespace Fedale\SettingBundle\Scoped;

use Fedale\SettingBundle\Scoped\Store\ListableScopedStoreInterface;
use Fedale\SettingBundle\Scoped\Store\ScopedStoreInterface;

/**
 * The administration of the scoped settings: listing the values stored, with their definitions,
 * and removing one even when its definition is gone (ScopedSettingsWriter refuses an unknown key).
 * Values are set with ScopedSettingsWriter, which checks them.
 *
 * Needs a store implementing ListableScopedStoreInterface (the Doctrine one does, through the
 * cache): see isSupported().
 */
final class ScopedSettingsAdmin
{
    public function __construct(
        private readonly ScopedStoreInterface $store,
        private readonly SettingDefinitionRegistry $definitions,
        private readonly ScopedSettingsResolver $resolver,
    ) {
    }

    public function isSupported(): bool
    {
        return $this->store instanceof ListableScopedStoreInterface && $this->store->supportsListing();
    }

    /**
     * @return list<StoredScopedSetting>
     */
    public function all(?int $tenantId = null, ?string $namespace = null): array
    {
        if (!$this->store instanceof ListableScopedStoreInterface || !$this->store->supportsListing()) {
            throw new \LogicException(sprintf('The scoped store %s cannot list its values: it does not implement %s.', get_debug_type($this->store), ListableScopedStoreInterface::class));
        }

        return $this->store->all($tenantId, $namespace);
    }

    /** The definition of a stored value; null: none any more (an orphan, to remove). */
    public function definition(StoredScopedSetting $setting): ?SettingDefinitionInterface
    {
        return $this->definitions->get($setting->namespace, $setting->key);
    }

    /**
     * Removes one value: its scope inherits again. Whether or not its definition exists.
     */
    public function remove(string $namespace, Scope $scope, string $key, int $tenantId): void
    {
        $this->store->save($namespace, $scope, $tenantId, [$key => null]);
        // The per-request bags of the resolver are stale now.
        $this->resolver->reset();
    }
}
