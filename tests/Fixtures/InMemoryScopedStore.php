<?php

namespace Fedale\SettingBundle\Tests\Fixtures;

use Fedale\SettingBundle\Scoped\Store\ListableScopedStoreInterface;
use Fedale\SettingBundle\Scoped\StoredScopedSetting;
use Fedale\SettingBundle\Scoped\Scope;
use Fedale\SettingBundle\Scoped\ScopeChain;
use Fedale\SettingBundle\Scoped\Store\ScopedStoreInterface;

/**
 * In-memory scoped store for tests. Records every load() call to check the
 * effect of the caches.
 */
final class InMemoryScopedStore implements ListableScopedStoreInterface
{
    /** @var list<array{namespace: string, scopes: list<string>, tenants: list<int>}> */
    public array $loads = [];

    /**
     * @param array<string, array<int, array<string, array<string, string>>>> $data namespace => tenant => scope => key => stored value
     */
    public function __construct(
        public array $data = [],
        public bool $listable = true,
    ) {
    }

    public function supportsListing(): bool
    {
        return $this->listable;
    }

    public function all(?int $tenantId = null, ?string $namespace = null): array
    {
        $all = [];
        foreach ($this->data as $ns => $tenants) {
            if (null !== $namespace && $ns !== $namespace) {
                continue;
            }
            foreach ($tenants as $tenant => $scopes) {
                if (null !== $tenantId && $tenant !== $tenantId) {
                    continue;
                }
                foreach ($scopes as $scope => $bag) {
                    [$level, $id] = array_pad(explode(':', $scope, 2), 2, null);
                    foreach ($bag as $key => $value) {
                        $all[] = new StoredScopedSetting($tenant, $ns, new Scope($level, $id), $key, $value);
                    }
                }
            }
        }

        return $all;
    }

    public function load(string $namespace, ScopeChain $chain, array $tenantIds): array
    {
        $scopes = array_map('strval', $chain->scopes);
        $this->loads[] = ['namespace' => $namespace, 'scopes' => $scopes, 'tenants' => $tenantIds];

        $result = [];
        foreach ($tenantIds as $tenantId) {
            foreach ($scopes as $scope) {
                if ([] !== $bag = $this->data[$namespace][$tenantId][$scope] ?? []) {
                    $result[$tenantId][$scope] = $bag;
                }
            }
        }

        return $result;
    }

    public function save(string $namespace, Scope $scope, int $tenantId, array $values): void
    {
        foreach ($values as $key => $value) {
            if (null === $value) {
                unset($this->data[$namespace][$tenantId][(string) $scope][$key]);
            } else {
                $this->data[$namespace][$tenantId][(string) $scope][$key] = $value;
            }
        }
    }
}
