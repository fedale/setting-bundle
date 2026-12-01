<?php

namespace Fedale\SettingBundle\Contract;

/**
 * The administration of the free-form settings: listing them, deactivating and deleting them, for
 * a page or a command that manages them. Values are written with SettingsManagerInterface::set(),
 * which validates them. Every change invalidates the cache of its tenant.
 *
 * Needs a storage implementing ManageableSettingStorageInterface (the Doctrine one does): see
 * isSupported().
 */
interface SettingsAdminInterface
{
    /** Whether the storage can be administered; the other methods throw \LogicException otherwise. */
    public function isSupported(): bool;

    /**
     * Every setting of a tenant, or of every tenant with null, active or not.
     *
     * @return list<StoredSetting>
     */
    public function all(?int $tenantId = null): array;

    /** One setting of a tenant (the current one when null), active or not; no fallback to tenant 0. */
    public function find(string $key, ?int $tenantId = null): ?StoredSetting;

    /**
     * An inactive setting is kept but not read: the tenant falls back to tenant 0, then to the
     * caller's default.
     *
     * @return bool false when there is no such setting
     */
    public function setActive(string $key, bool $active, ?int $tenantId = null): bool;

    /**
     * @return bool false when there was no such setting
     */
    public function delete(string $key, ?int $tenantId = null): bool;
}
