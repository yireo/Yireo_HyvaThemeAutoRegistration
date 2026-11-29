<?php

declare(strict_types=1);

namespace Yireo\HyvaThemeAutoRegistration\Test\Integration\Utils;

use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\ComponentsDir;
use PHPUnit\Framework\TestCase;
use Yireo\HyvaThemeAutoRegistration\Utils\HyvaFiles;

class HyvaFilesTest extends TestCase
{
    #[ComponentsDir('../../../../vendor/yireo/magento2-hyva-theme-auto-registration/Test/Integration/_modules')]
    public function testHasHyvaFiles()
    {
        $hyvaFiles = ObjectManager::getInstance()->get(HyvaFiles::class);

        $this->assertTrue($hyvaFiles->hasHyvaFiles('Yireo_Test1'));
        $this->assertTrue($hyvaFiles->hasHyvaFiles('YireoTraining_Test3'));
        $this->assertFalse($hyvaFiles->hasHyvaFiles('Yireo_Test4'));
        $this->assertFalse($hyvaFiles->hasHyvaFiles('Missing_Module'));
    }
}
