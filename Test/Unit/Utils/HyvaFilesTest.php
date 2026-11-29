<?php

declare(strict_types=1);

namespace Yireo\HyvaThemeAutoRegistration\Test\Unit\Utils;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\HyvaThemeAutoRegistration\Utils\HyvaFiles;

class HyvaFilesTest extends TestCase
{
    public function testGetFiles(): void
    {
        $hyvaFiles = new HyvaFiles(
            $this->createMock(ComponentRegistrar::class),
            $this->createMock(FileDriver::class)
        );

        $this->assertSame([
            'view/base/tailwind/tailwind.config.js',
            'view/base/tailwind/tailwind-source.css',
            'view/frontend/tailwind/tailwind.config.js',
            'view/frontend/tailwind/tailwind-source.css',
        ], $hyvaFiles->getFiles());
    }

    public function testHasHyvaFilesReturnsFalseForUnregisteredModule(): void
    {
        $fileDriver = $this->createMock(FileDriver::class);
        $fileDriver->expects($this->never())->method('isExists');

        $hyvaFiles = new HyvaFiles($this->getComponentRegistrar(null), $fileDriver);

        $this->assertFalse($hyvaFiles->hasHyvaFiles('Missing_Module'));
    }

    /**
     * @dataProvider provideHyvaFiles
     */
    #[DataProvider('provideHyvaFiles')]
    public function testHasHyvaFilesReturnsTrueForSingleFile(string $file): void
    {
        $fileDriver = $this->createMock(FileDriver::class);
        $fileDriver->method('isExists')->willReturnCallback(
            fn (string $path) => $path === '/var/www/app/code/Foo/Bar/' . $file
        );

        $hyvaFiles = new HyvaFiles($this->getComponentRegistrar('/var/www/app/code/Foo/Bar'), $fileDriver);

        $this->assertTrue($hyvaFiles->hasHyvaFiles('Foo_Bar'));
    }

    public static function provideHyvaFiles(): array
    {
        return [
            'base tailwind.config.js' => ['view/base/tailwind/tailwind.config.js'],
            'base tailwind-source.css' => ['view/base/tailwind/tailwind-source.css'],
            'frontend tailwind.config.js' => ['view/frontend/tailwind/tailwind.config.js'],
            'frontend tailwind-source.css' => ['view/frontend/tailwind/tailwind-source.css'],
        ];
    }

    public function testHasHyvaFilesReturnsFalseWithoutFiles(): void
    {
        $checkedPaths = [];
        $fileDriver = $this->createMock(FileDriver::class);
        $fileDriver->method('isExists')->willReturnCallback(function (string $path) use (&$checkedPaths) {
            $checkedPaths[] = $path;
            return false;
        });

        $hyvaFiles = new HyvaFiles($this->getComponentRegistrar('/var/www/app/code/Foo/Bar'), $fileDriver);

        $this->assertFalse($hyvaFiles->hasHyvaFiles('Foo_Bar'));
        $this->assertSame(
            array_map(fn (string $file) => '/var/www/app/code/Foo/Bar/' . $file, $hyvaFiles->getFiles()),
            $checkedPaths
        );
    }

    private function getComponentRegistrar(?string $path): ComponentRegistrar
    {
        $componentRegistrar = $this->createMock(ComponentRegistrar::class);
        $componentRegistrar->method('getPath')
            ->with(ComponentRegistrar::MODULE, $this->anything())
            ->willReturn($path);

        return $componentRegistrar;
    }
}
