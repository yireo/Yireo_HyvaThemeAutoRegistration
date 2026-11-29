<?php

declare(strict_types=1);

namespace Yireo\HyvaThemeAutoRegistration\Test\Unit\Observer;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Module\ModuleList;
use PHPUnit\Framework\TestCase;
use Yireo\HyvaThemeAutoRegistration\Observer\RegisterModuleForHyvaConfig;
use Yireo\HyvaThemeAutoRegistration\Utils\HyvaFiles;

class RegisterModuleForHyvaConfigTest extends TestCase
{
    private const ROOT = '/var/www/html';

    private array $modulePaths = [
        'Yireo_Foo' => self::ROOT . '/app/code/Yireo/Foo',
        'Yireo_Bar' => self::ROOT . '/app/code/Yireo/Bar',
        'YireoTraining_Baz' => self::ROOT . '/vendor/yireo-training/baz',
        'AcmeYireo_Foo' => self::ROOT . '/app/code/AcmeYireo/Foo',
        'Foo_Bar' => self::ROOT . '/app/code/Foo/Bar',
        'Outside_Root' => '/data/git/outside-root',
    ];

    private array $modulesWithHyvaFiles = ['Yireo_Foo', 'YireoTraining_Baz', 'AcmeYireo_Foo'];

    public function testIgnoresMissingConfig(): void
    {
        $observer = new Observer(['event' => new DataObject()]);

        $this->getTarget(moduleNames: ['Foo_Bar'])->execute($observer);

        $this->assertNull($observer->getEvent()->getData('config'));
    }

    public function testIgnoresConfigThatIsNoDataObject(): void
    {
        $config = ['extensions' => []];
        $observer = new Observer(['event' => new DataObject(['config' => $config])]);

        $this->getTarget(moduleNames: ['Foo_Bar'])->execute($observer);

        $this->assertSame($config, $observer->getEvent()->getData('config'));
    }

    public function testTreatsInvalidExtensionsAsEmptyList(): void
    {
        $config = new DataObject(['extensions' => 'invalid']);

        $this->execute($config, $this->getTarget(moduleNames: ['Foo_Bar']));

        $this->assertSame([['src' => 'app/code/Foo/Bar']], $config->getData('extensions'));
    }

    public function testTreatsMissingExtensionsAsEmptyList(): void
    {
        $config = new DataObject();

        $this->execute($config, $this->getTarget(moduleNames: ['Foo_Bar']));

        $this->assertSame([['src' => 'app/code/Foo/Bar']], $config->getData('extensions'));
    }

    public function testAddsModuleNamesWithoutHyvaFiles(): void
    {
        $this->assertSame(
            [['src' => 'app/code/Foo/Bar']],
            $this->getExtensions($this->getTarget(moduleNames: ['Foo_Bar']))
        );
    }

    public function testSkipsInvalidModuleNames(): void
    {
        $target = $this->getTarget(moduleNames: ['', 42, null, ['Foo_Bar'], 'Foo_Bar']);

        $this->assertSame([['src' => 'app/code/Foo/Bar']], $this->getExtensions($target));
    }

    public function testSkipsUnregisteredModules(): void
    {
        $target = $this->getTarget(
            moduleNames: ['Missing_Module'],
            moduleList: ['Yireo_Missing'],
            modulePrefixes: ['Yireo_'],
            modulesWithHyvaFiles: ['Yireo_Missing']
        );

        $this->assertSame([], $this->getExtensions($target));
    }

    public function testAddsModulesMatchingPrefixWithHyvaFiles(): void
    {
        $target = $this->getTarget(
            moduleList: ['Yireo_Foo', 'Yireo_Bar', 'Foo_Bar'],
            modulePrefixes: ['Yireo_']
        );

        $this->assertSame([['src' => 'app/code/Yireo/Foo']], $this->getExtensions($target));
    }

    public function testMatchesPrefixOnlyAtStartOfModuleName(): void
    {
        $target = $this->getTarget(
            moduleList: ['Yireo_Foo', 'AcmeYireo_Foo'],
            modulePrefixes: ['Yireo_']
        );

        $this->assertSame([['src' => 'app/code/Yireo/Foo']], $this->getExtensions($target));
    }

    public function testIgnoresInvalidPrefixes(): void
    {
        $target = $this->getTarget(
            moduleList: ['Yireo_Foo', 'AcmeYireo_Foo'],
            modulePrefixes: ['', null, 42, ['Yireo_']]
        );

        $this->assertSame([], $this->getExtensions($target));
    }

    public function testSupportsMultiplePrefixes(): void
    {
        $target = $this->getTarget(
            moduleList: ['Yireo_Foo', 'YireoTraining_Baz', 'AcmeYireo_Foo'],
            modulePrefixes: ['Yireo_', 'YireoTraining_']
        );

        $this->assertSame([
            ['src' => 'app/code/Yireo/Foo'],
            ['src' => 'vendor/yireo-training/baz'],
        ], $this->getExtensions($target));
    }

    public function testSkipModulesWinsOverModuleNamesAndPrefixes(): void
    {
        $target = $this->getTarget(
            moduleNames: ['Foo_Bar'],
            moduleList: ['Yireo_Foo', 'YireoTraining_Baz'],
            modulePrefixes: ['Yireo_', 'YireoTraining_'],
            skipModules: ['Foo_Bar', 'Yireo_Foo']
        );

        $this->assertSame([['src' => 'vendor/yireo-training/baz']], $this->getExtensions($target));
    }

    public function testStripsRootWithTrailingSlash(): void
    {
        $target = $this->getTarget(moduleNames: ['Foo_Bar'], root: self::ROOT . '/');

        $this->assertSame([['src' => 'app/code/Foo/Bar']], $this->getExtensions($target));
    }

    public function testKeepsAbsolutePathOutsideRoot(): void
    {
        $target = $this->getTarget(moduleNames: ['Outside_Root']);

        $this->assertSame([['src' => '/data/git/outside-root']], $this->getExtensions($target));
    }

    public function testDoesNotStripRootThatIsOnlyAPrefixOfTheDirectoryName(): void
    {
        $this->modulePaths['Foo_Bar'] = self::ROOT . '-other/app/code/Foo/Bar';

        $target = $this->getTarget(moduleNames: ['Foo_Bar']);

        $this->assertSame([['src' => self::ROOT . '-other/app/code/Foo/Bar']], $this->getExtensions($target));
    }

    public function testDoesNotAddAlreadyDefinedPath(): void
    {
        $existing = [['src' => 'app/code/Foo/Bar']];

        $this->assertSame($existing, $this->getExtensions($this->getTarget(moduleNames: ['Foo_Bar']), $existing));
    }

    public function testDoesNotAddModuleTwice(): void
    {
        $target = $this->getTarget(
            moduleNames: ['Yireo_Foo', 'Yireo_Foo'],
            moduleList: ['Yireo_Foo'],
            modulePrefixes: ['Yireo_']
        );

        $this->assertSame([['src' => 'app/code/Yireo/Foo']], $this->getExtensions($target));
    }

    public function testKeepsExistingEntriesInOrder(): void
    {
        $existing = [['src' => 'vendor/hyva-themes/foo'], ['foo' => 'bar'], 'invalid'];

        $extensions = $this->getExtensions($this->getTarget(moduleNames: ['Foo_Bar']), $existing);

        $this->assertSame([...$existing, ['src' => 'app/code/Foo/Bar']], $extensions);
    }

    private function getExtensions(RegisterModuleForHyvaConfig $target, mixed $extensions = []): mixed
    {
        $config = new DataObject(['extensions' => $extensions]);
        $this->execute($config, $target);

        return $config->getData('extensions');
    }

    private function execute(DataObject $config, RegisterModuleForHyvaConfig $target): void
    {
        $target->execute(new Observer(['event' => new DataObject(['config' => $config])]));
    }

    private function getTarget(
        array $moduleNames = [],
        array $moduleList = [],
        array $modulePrefixes = [],
        array $skipModules = [],
        ?array $modulesWithHyvaFiles = null,
        string $root = self::ROOT,
    ): RegisterModuleForHyvaConfig {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $componentRegistrar->method('getPath')->willReturnCallback(
            fn (string $type, string $moduleName) => $this->modulePaths[$moduleName] ?? null
        );

        $directoryList = $this->createMock(DirectoryList::class);
        $directoryList->method('getRoot')->willReturn($root);

        $moduleListMock = $this->createMock(ModuleList::class);
        $moduleListMock->method('getAll')->willReturn(array_combine(
            $moduleList,
            array_map(fn (string $moduleName) => ['name' => $moduleName], $moduleList)
        ));

        $modulesWithHyvaFiles ??= $this->modulesWithHyvaFiles;
        $hyvaFiles = $this->createMock(HyvaFiles::class);
        $hyvaFiles->method('hasHyvaFiles')->willReturnCallback(
            fn (string $moduleName) => in_array($moduleName, $modulesWithHyvaFiles, true)
        );

        return new RegisterModuleForHyvaConfig(
            $componentRegistrar,
            $directoryList,
            $moduleListMock,
            $hyvaFiles,
            $moduleNames,
            $modulePrefixes,
            $skipModules
        );
    }
}
