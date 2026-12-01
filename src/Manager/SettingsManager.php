<?php

namespace Fedale\SettingBundle\Manager;

use Fedale\SettingBundle\Contract\ManageableSettingStorageInterface;
use Fedale\SettingBundle\Contract\SettingsAdminInterface;
use Fedale\SettingBundle\Contract\SettingsManagerInterface;
use Fedale\SettingBundle\Contract\SettingStorageInterface;
use Fedale\SettingBundle\Contract\StoredSetting;
use Fedale\SettingBundle\Contract\SettingValidatorInterface;
use Fedale\SettingBundle\Contract\TenantProviderInterface;
use Fedale\SettingBundle\Setting\Validation\NullSettingValidator;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Implementazione dei settings con fallback per-tenant e cache a layer.
 *
 * I layer (tenant globale 0 e tenant richiesto) sono cachati separatamente
 * sotto "settings.{tenantId}" e fusi in memoria a ogni lettura: cosi una
 * modifica al tenant 0 si propaga a tutti i tenant invalidando una sola voce.
 */
final class SettingsManager implements SettingsManagerInterface, SettingsAdminInterface
{
    /** Tenant dei default globali. */
    public const GLOBAL_TENANT = 0;

    private const CACHE_PREFIX = 'settings.';

    /**
     * Memo per-request delle mappe gia' fuse, indicizzato per tenant.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $runtime = [];

    private readonly SettingValidatorInterface $validator;

    public function __construct(
        private readonly SettingStorageInterface $storage,
        private readonly TenantProviderInterface $tenantProvider,
        private readonly CacheItemPoolInterface $cache,
        private readonly ?int $ttl = null,
        ?SettingValidatorInterface $validator = null,
    ) {
        // Free-form by default: no rules unless a validator is injected.
        $this->validator = $validator ?? new NullSettingValidator();
    }

    public function get(
        string $key,
        mixed $default = null,
        ?int $tenantId = null,
    ): mixed {
        $merged = $this->resolveMerged(
            $tenantId ?? $this->tenantProvider->getCurrentTenantId()
        );

        // array_key_exists, non isset: un valore null/false/0 salvato e' valido
        // e non deve essere scambiato col default.
        return array_key_exists($key, $merged) ? $merged[$key] : $default;
    }

    public function set(
        string $key,
        mixed $value,
        ?int $tenantId = null,
        string $type = 'string',
    ): void {
        $tenantId ??= $this->tenantProvider->getCurrentTenantId();

        // Enforce per-key rules before persisting; throws on violation.
        $this->validator->validate($key, $value, $type);

        $this->storage->upsert($tenantId, $key, $value, $type, true);

        $this->forget($tenantId);
    }

    public function isSupported(): bool
    {
        return $this->storage instanceof ManageableSettingStorageInterface;
    }

    public function all(?int $tenantId = null): array
    {
        return $this->manageable()->all($tenantId);
    }

    public function find(string $key, ?int $tenantId = null): ?StoredSetting
    {
        return $this->manageable()->findSetting($tenantId ?? $this->tenantProvider->getCurrentTenantId(), $key);
    }

    public function setActive(string $key, bool $active, ?int $tenantId = null): bool
    {
        $tenantId ??= $this->tenantProvider->getCurrentTenantId();
        $changed = $this->manageable()->setActive($tenantId, $key, $active);
        $this->forget($tenantId);

        return $changed;
    }

    public function delete(string $key, ?int $tenantId = null): bool
    {
        $tenantId ??= $this->tenantProvider->getCurrentTenantId();
        $deleted = $this->manageable()->delete($tenantId, $key);
        $this->forget($tenantId);

        return $deleted;
    }

    private function manageable(): ManageableSettingStorageInterface
    {
        return $this->storage instanceof ManageableSettingStorageInterface
            ? $this->storage
            : throw new \LogicException(sprintf('The settings storage %s cannot be administered: it does not implement %s.', get_debug_type($this->storage), ManageableSettingStorageInterface::class));
    }

    /**
     * A tenant's layer changed: its cache item and the maps merged in this request are stale.
     */
    private function forget(int $tenantId): void
    {
        $this->cache->deleteItem(self::CACHE_PREFIX . $tenantId);

        // Changing the global layer makes every merged map of this request stale (they all
        // include tenant 0); otherwise only the tenant touched.
        if (self::GLOBAL_TENANT === $tenantId) {
            $this->runtime = [];
        } else {
            unset($this->runtime[$tenantId]);
        }
    }

    /**
     * Default globali sovrascritti dagli override del tenant.
     *
     * @return array<string, mixed>
     */
    private function resolveMerged(int $tenantId): array
    {
        if (isset($this->runtime[$tenantId])) {
            return $this->runtime[$tenantId];
        }

        $global = $this->loadLayer(self::GLOBAL_TENANT);
        $layer = self::GLOBAL_TENANT === $tenantId
            ? []
            : $this->loadLayer($tenantId);

        return $this->runtime[$tenantId] = [...$global, ...$layer];
    }

    /**
     * Settings grezzi di un singolo tenant, dalla cache o dallo storage.
     *
     * @return array<string, mixed>
     */
    private function loadLayer(int $tenantId): array
    {
        $item = $this->cache->getItem(self::CACHE_PREFIX . $tenantId);

        if ($item->isHit()) {
            return $item->get();
        }

        $data = $this->storage->loadTenant($tenantId);

        $item->set($data);

        if (null !== $this->ttl) {
            $item->expiresAfter($this->ttl);
        }

        $this->cache->save($item);

        return $data;
    }
}
