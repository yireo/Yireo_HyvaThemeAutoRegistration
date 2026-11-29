<?php

declare(strict_types=1);

namespace Yireo\HyvaThemeAutoRegistration\Test\Integration\Hyva;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use Yireo\HyvaThemeAutoRegistration\Observer\RegisterModuleForHyvaConfig;

class ConfigGenerateTest extends TestCase
{
    private const HYVA_MODULES_CONFIG = 'Hyva\\Theme\\Model\\HyvaModulesConfig';

    public function testIfHyvaConfigContainsRegisteredModules()
    {
        if (!class_exists(self::HYVA_MODULES_CONFIG)) {
            $this->markTestSkipped('Hyva_Theme is not installed');
        }

        $config = new DataObject();
        $observer = ObjectManager::getInstance()->create(Observer::class);
        $observer->setEvent(new DataObject(['config' => $config]));
        ObjectManager::getInstance()->create(RegisterModuleForHyvaConfig::class)->execute($observer);
        $expectedPaths = array_column($config->getData('extensions'), 'src');

        $hyvaModulesConfig = ObjectManager::getInstance()->get(self::HYVA_MODULES_CONFIG);
        $hyvaConfig = json_decode($hyvaModulesConfig->getJson(), true);
        $this->assertIsArray($hyvaConfig);

        $hyvaPaths = array_column($hyvaConfig['extensions'] ?? [], 'src');
        foreach ($expectedPaths as $expectedPath) {
            $this->assertContains($expectedPath, $hyvaPaths, var_export($hyvaPaths, true));
        }

        $this->assertSame(array_values(array_unique($hyvaPaths)), $hyvaPaths);
    }
}
