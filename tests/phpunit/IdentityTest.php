<?php

declare(strict_types=1);

use Tangible\Foundation\Identity;

/**
 * Identity is a contract between packages released apart, so its shape is
 * pinned: a second method would break every implementation already on a site.
 */
class IdentityTest extends WP_UnitTestCase {
    public function test_it_is_one_method_that_returns_the_credential_or_null(): void {
        $identity = new ReflectionClass(Identity::class);

        $this->assertTrue($identity->isInterface());
        $this->assertSame(['credential'], array_map(static fn (ReflectionMethod $method): string => $method->getName(), $identity->getMethods()));

        $credential = $identity->getMethod('credential');
        $this->assertSame(0, $credential->getNumberOfParameters());
        $this->assertSame('?string', (string) $credential->getReturnType());
    }
}
