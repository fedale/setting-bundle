<?php

namespace Fedale\SettingBundle\Tests\Scoped;

use Fedale\SettingBundle\Scoped\Scope;
use Fedale\SettingBundle\Scoped\ScopeChain;
use Fedale\SettingBundle\Scoped\ScopedSettingsAdmin;
use Fedale\SettingBundle\Scoped\ScopedSettingsResolver;
use Fedale\SettingBundle\Scoped\SettingDefinitionRegistry;
use Fedale\SettingBundle\Scoped\SettingType;
use Fedale\SettingBundle\Scoped\Store\CachingScopedStore;
use Fedale\SettingBundle\Scoped\Store\NullScopedStore;
use Fedale\SettingBundle\Tests\Fixtures\FixedTenantProvider;
use Fedale\SettingBundle\Tests\Fixtures\InMemoryScopedStore;
use Fedale\SettingBundle\Tests\Fixtures\TestSettingDefinition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

#[CoversClass(ScopedSettingsAdmin::class)]
#[CoversClass(CachingScopedStore::class)]
final class ScopedSettingsAdminTest extends TestCase
{
    private InMemoryScopedStore $inner;

    private SettingDefinitionRegistry $registry;

    private ScopedSettingsResolver $resolver;

    private ScopedSettingsAdmin $admin;

    protected function setUp(): void
    {
        $this->inner = new InMemoryScopedStore(['test.ui' => [
            0 => ['global' => ['renderer' => 'table']],
            5 => ['grid:users' => ['renderer' => 'cards', 'gone' => 'x']],
        ]]);
        $this->registry = new SettingDefinitionRegistry([
            new TestSettingDefinition('renderer', SettingType::Enum, levels: ['global', 'grid'], choices: ['table' => 'table', 'cards' => 'cards']),
        ]);
        // Through the cache, as the bundle wires it.
        $store = new CachingScopedStore($this->inner, new ArrayAdapter());
        $this->resolver = new ScopedSettingsResolver($this->registry, $store, new FixedTenantProvider(5));
        $this->admin = new ScopedSettingsAdmin($store, $this->registry, $this->resolver);
    }

    public function testListsTheStoredValuesWithTheirDefinitions(): void
    {
        self::assertTrue($this->admin->isSupported());

        $rows = array_map(static fn ($s): string => \sprintf('%d %s %s %s=%s', $s->tenantId, $s->namespace, $s->scope, $s->key, $s->value), $this->admin->all());
        self::assertSame(['0 test.ui global renderer=table', '5 test.ui grid:users renderer=cards', '5 test.ui grid:users gone=x'], $rows);
        self::assertCount(2, $this->admin->all(5));
        self::assertSame([], $this->admin->all(namespace: 'other'));

        [, , $orphan] = $this->admin->all();
        self::assertNull($this->admin->definition($orphan), 'its definition is gone');
        self::assertNotNull($this->admin->definition($this->admin->all(0)[0]));
    }

    public function testRemovesAValueEvenAnOrphanAndTheResolverSeesItAtOnce(): void
    {
        $chain = ScopeChain::of(new Scope('grid', 'users'), Scope::global());
        self::assertSame('cards', $this->resolver->get('test.ui', 'renderer', $chain)?->value);

        $this->admin->remove('test.ui', new Scope('grid', 'users'), 'renderer', 5);
        self::assertSame('table', $this->resolver->get('test.ui', 'renderer', $chain)?->value, 'the cache and the bags were invalidated');

        $this->admin->remove('test.ui', new Scope('grid', 'users'), 'gone', 5);
        self::assertSame([], $this->admin->all(5));
    }

    public function testAStoreThatCannotList(): void
    {
        $admin = new ScopedSettingsAdmin(new CachingScopedStore(new InMemoryScopedStore(listable: false), new ArrayAdapter()), $this->registry, $this->resolver);
        self::assertFalse($admin->isSupported());
        self::assertFalse((new ScopedSettingsAdmin(new NullScopedStore(), $this->registry, $this->resolver))->isSupported());

        $this->expectException(\LogicException::class);
        $admin->all();
    }
}
