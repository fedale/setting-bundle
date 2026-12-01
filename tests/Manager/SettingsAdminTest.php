<?php

namespace Fedale\SettingBundle\Tests\Manager;

use Fedale\SettingBundle\Manager\SettingsManager;
use Fedale\SettingBundle\Tests\Fixtures\FixedTenantProvider;
use Fedale\SettingBundle\Tests\Fixtures\InMemorySettingStorage;
use Fedale\SettingBundle\Tests\Fixtures\ManageableInMemorySettingStorage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

#[CoversClass(SettingsManager::class)]
final class SettingsAdminTest extends TestCase
{
    public function testListsEverySettingActiveOrNotByTenantAndName(): void
    {
        $manager = new SettingsManager($storage = new ManageableInMemorySettingStorage(), new FixedTenantProvider(5), new ArrayAdapter());
        $manager->set('general.title', 'Acme');
        $manager->set('general.theme', 'dark', tenantId: 0);
        $manager->set('limits.users', 10, type: 'int');
        $storage->setActive(5, 'limits.users', false);

        $names = array_map(static fn ($s): string => $s->tenantId.':'.$s->name, $manager->all());
        self::assertSame(['0:general.theme', '5:general.title', '5:limits.users'], $names);
        self::assertCount(2, $manager->all(5));

        $users = $manager->find('limits.users');
        self::assertNotNull($users);
        self::assertSame([10, 'int', false], [$users->value, $users->type, $users->active]);
        self::assertNull($manager->find('general.theme'), 'no fallback to tenant 0');
    }

    public function testDeactivatingFallsBackAndInvalidatesTheCache(): void
    {
        $manager = new SettingsManager($storage = new ManageableInMemorySettingStorage(), new FixedTenantProvider(5), new ArrayAdapter());
        $manager->set('general.title', 'Platform', tenantId: 0);
        $manager->set('general.title', 'Acme');
        self::assertSame('Acme', $manager->get('general.title'));

        self::assertTrue($manager->setActive('general.title', false));
        self::assertSame('Platform', $manager->get('general.title'), 'read again, not from the stale layer');
        self::assertTrue($manager->setActive('general.title', true));
        self::assertSame('Acme', $manager->get('general.title'));
        self::assertFalse($manager->setActive('no.such', false));
    }

    public function testDeletingFallsBackAndInvalidatesTheCache(): void
    {
        $manager = new SettingsManager(new ManageableInMemorySettingStorage(), new FixedTenantProvider(5), new ArrayAdapter());
        $manager->set('general.title', 'Platform', tenantId: 0);
        $manager->set('general.title', 'Acme');
        self::assertSame('Acme', $manager->get('general.title'));

        self::assertTrue($manager->delete('general.title'));
        self::assertSame('Platform', $manager->get('general.title'));
        self::assertTrue($manager->delete('general.title', 0));
        self::assertSame('default', $manager->get('general.title', 'default'));
        self::assertFalse($manager->delete('general.title'));
    }

    public function testAStorageThatCannotBeAdministered(): void
    {
        $manager = new SettingsManager(new InMemorySettingStorage(), new FixedTenantProvider(5), new ArrayAdapter());
        self::assertFalse($manager->isSupported());

        $this->expectException(\LogicException::class);
        $manager->all();
    }
}
