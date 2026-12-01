<?php

namespace Fedale\SettingBundle\Scoped;

/**
 * A scoped setting as stored, for an administration page: where it is set, its key and its value
 * in stored form (see SettingTypeCaster; its definition, if it still exists, reads it).
 */
final class StoredScopedSetting
{
    public function __construct(
        public readonly int $tenantId,
        public readonly string $namespace,
        public readonly Scope $scope,
        public readonly string $key,
        public readonly string $value,
        public readonly ?\DateTimeImmutable $updatedAt = null,
    ) {
    }
}
