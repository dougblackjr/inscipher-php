<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Tns\Inscipher\Inscipher;

final class SmokeTest extends TestCase
{
    public function testFactory(): void
    {
        $this->assertTrue(class_exists(Inscipher::class));
    }
}
