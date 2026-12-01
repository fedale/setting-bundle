<?php

namespace Fedale\SettingBundle\Contract;

/**
 * A free-form setting as stored, for an administration page: active or not, with its type and
 * its last change.
 */
final class StoredSetting
{
    public function __construct(
        public readonly int $tenantId,
        public readonly string $name,
        /** The value in its native type (see ValueCaster). */
        public readonly mixed $value,
        /** string, int, float, bool or json. */
        public readonly string $type,
        public readonly bool $active,
        public readonly ?\DateTimeImmutable $updatedAt = null,
    ) {
    }
}
