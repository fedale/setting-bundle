<?php

namespace Fedale\SettingBundle\Tests\Fixtures;

use Fedale\SettingBundle\Contract\ManageableSettingStorageInterface;
use Fedale\SettingBundle\Contract\StoredSetting;

/**
 * In-memory storage that can be administered: keeps the type and the active flag of each setting.
 * Counts the loadTenant() calls, to check the cache's invalidation.
 */
final class ManageableInMemorySettingStorage implements ManageableSettingStorageInterface
{
    /** @var array<int, array<string, array{value: mixed, type: string, active: bool}>> */
    private array $rows = [];

    /** @var array<int, int> */
    public array $loadCalls = [];

    public function loadTenant(int $tenantId): array
    {
        $this->loadCalls[$tenantId] = ($this->loadCalls[$tenantId] ?? 0) + 1;
        $values = [];
        foreach ($this->rows[$tenantId] ?? [] as $name => $row) {
            if ($row['active']) {
                $values[$name] = $row['value'];
            }
        }

        return $values;
    }

    public function upsert(int $tenantId, string $name, mixed $value, string $type, bool $active): void
    {
        $this->rows[$tenantId][$name] = ['value' => $value, 'type' => $type, 'active' => $active];
    }

    public function all(?int $tenantId = null): array
    {
        $all = [];
        ksort($this->rows);
        foreach ($this->rows as $tenant => $rows) {
            if (null !== $tenantId && $tenant !== $tenantId) {
                continue;
            }
            ksort($rows);
            foreach ($rows as $name => $row) {
                $all[] = new StoredSetting($tenant, $name, $row['value'], $row['type'], $row['active']);
            }
        }

        return $all;
    }

    public function findSetting(int $tenantId, string $name): ?StoredSetting
    {
        $row = $this->rows[$tenantId][$name] ?? null;

        return null === $row ? null : new StoredSetting($tenantId, $name, $row['value'], $row['type'], $row['active']);
    }

    public function setActive(int $tenantId, string $name, bool $active): bool
    {
        if (!isset($this->rows[$tenantId][$name])) {
            return false;
        }
        $this->rows[$tenantId][$name]['active'] = $active;

        return true;
    }

    public function delete(int $tenantId, string $name): bool
    {
        if (!isset($this->rows[$tenantId][$name])) {
            return false;
        }
        unset($this->rows[$tenantId][$name]);

        return true;
    }
}
