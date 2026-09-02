<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\PageOrPostOption\Tests;

use FixtureMetabox;
use Gebruederheitz\Wordpress\PageOrPostOption\AbstractPageOrPostOption;
use Gebruederheitz\Wordpress\PageOrPostOption\NonceField;
use PHPUnit\Framework\TestCase;

class FixtureTextOption extends AbstractPageOrPostOption
{
    protected static $key = 'fixture_text_option';

    protected static $inputLabel = 'Fixture Text Option';
}

/**
 * Crucial-path tests for the plain text page/post option: it must derive
 * its meta key deterministically, and onChange() must sanitize incoming
 * request data before persisting it.
 */
class PageOrPostOptionTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['__test_post_meta'] = [];
    }

    public function testGetMetaKeyPrefixesKeyWithUnderscore(): void
    {
        $this->assertSame(
            '_fixture_text_option',
            FixtureTextOption::getMetaKey()
        );
    }

    public function testOnChangeSanitizesPersistsAndIsReadableViaGetValue(): void
    {
        $option = new FixtureTextOption(
            new FixtureMetabox(),
            NonceField::getInstance()
        );

        $option->onChange(42, [
            'fixture_text_option' => '  <b>hello</b>  ',
        ]);

        $this->assertSame('hello', FixtureTextOption::getValue(42));

        // A missing field must be persisted as an empty string, not left
        // untouched or stored as null.
        $option->onChange(42, []);

        $this->assertSame('', FixtureTextOption::getValue(42));
    }
}
