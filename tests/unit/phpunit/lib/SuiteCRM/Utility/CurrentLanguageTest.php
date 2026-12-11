<?php

use VaultIQ\Test\SuitePHPUnitFrameworkTestCase;

class CurrentLanguageTest extends SuitePHPUnitFrameworkTestCase
{
    /**
     * @var \UnitTester
     */
    protected $tester;

    /**
     * @var \VaultIQ\Utility\CurrentLanguage $paths
     */
    private static $language;


    protected function setUp(): void
    {
        parent::setUp();
        if (self::$language === null) {
            self::$language = new \VaultIQ\Utility\CurrentLanguage();
        }
    }

    public function testGetCurrentLanguage(): void
    {
        $language = self::$language->getCurrentLanguage();
        self::assertNotEmpty($language);
    }
}
