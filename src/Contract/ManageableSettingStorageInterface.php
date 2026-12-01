<?php

namespace Fedale\SettingBundle\Contract;

/**
 * A storage that can also list, deactivate and delete its settings: what SettingsAdminInterface
 * needs. Optional: a storage implementing only SettingStorageInterface keeps working, without the
 * administration (SettingsAdminInterface::isSupported() is false then).
 */
interface ManageableSettingStorageInterface extends SettingStorageInterface
{
    /**
     * Every setting of a tenant, or of every tenant with null, active or not, by tenant and name.
     *
     * @return list<StoredSetting>
     */
    public function all(?int $tenantId = null): array;

    public function findSetting(int $tenantId, string $name): ?StoredSetting;

    /**
     * @return bool false when there is no such setting
     */
    public function setActive(int $tenantId, string $name, bool $active): bool;

    /**
     * @return bool false when there was no such setting
     */
    public function delete(int $tenantId, string $name): bool;
}
