<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\PageOrPostOption\Tests;

use FixtureMetabox;
use Gebruederheitz\Wordpress\PageOrPostOption\AbstractBooleanPageOrPostOption;
use Gebruederheitz\Wordpress\PageOrPostOption\NonceField;
use PHPUnit\Framework\TestCase;

class FixtureBooleanOption extends AbstractBooleanPageOrPostOption
{
    protected static $key = 'fixture_flag';

    protected static $inputLabel = 'Fixture Flag';
}

/**
 * Crucial-path tests for the boolean page/post option variant: the
 * checkbox's on/off submission must translate to a real bool, in both
 * directions (write via onChange(), read via getValue()).
 */
class BooleanPageOrPostOptionTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['__test_post_meta'] = [];
    }

    public function testOnChangeStoresTrueOnlyWhenCheckboxSubmittedAsOn(): void
    {
        $option = new FixtureBooleanOption(
            new FixtureMetabox(),
            NonceField::getInstance()
        );

        $option->onChange(7, ['fixture_flag' => 'on']);
        $this->assertTrue($GLOBALS['__test_post_meta'][7]['_fixture_flag']);

        $option->onChange(7, []);
        $this->assertFalse($GLOBALS['__test_post_meta'][7]['_fixture_flag']);
    }

    public function testGetValueCastsStoredMetaToBool(): void
    {
        $GLOBALS['__test_post_meta'][7]['_fixture_flag'] = '1';
        $this->assertTrue(FixtureBooleanOption::getValue(7));

        $GLOBALS['__test_post_meta'][7]['_fixture_flag'] = '';
        $this->assertFalse(FixtureBooleanOption::getValue(7));
    }
}
