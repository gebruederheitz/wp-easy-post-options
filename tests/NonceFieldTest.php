<?php

declare(strict_types=1);

namespace Gebruederheitz\Wordpress\PageOrPostOption\Tests;

use Gebruederheitz\Wordpress\PageOrPostOption\NonceField;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Crucial-path tests for the nonce validation gate every save_post handler
 * relies on: a request without a (valid) nonce must fail validation, one
 * with a valid nonce must pass.
 */
class NonceFieldTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['__test_wp_verify_nonce_result'] = true;

        // NonceField is a singleton; reset its internal state between
        // tests so each test starts from a clean slate.
        $instance = NonceField::getInstance();
        $isValidated = new ReflectionProperty(NonceField::class, 'isValidated');
        $isValidated->setAccessible(true);
        $isValidated->setValue($instance, false);
    }

    public function testValidateReturnsTrueForValidNonce(): void
    {
        $GLOBALS['__test_wp_verify_nonce_result'] = true;

        $result = NonceField::getInstance()->validate([
            'sillynet-pageoptions-nonce' => 'a-valid-nonce',
        ]);

        $this->assertTrue($result);
    }

    public function testValidateReturnsFalseWhenNonceMissingOrInvalid(): void
    {
        $GLOBALS['__test_wp_verify_nonce_result'] = false;

        $missing = NonceField::getInstance()->validate([]);

        $this->assertFalse($missing);
    }
}
