<?php

declare(strict_types=1);

namespace kim\present\factory\skin\tests;

use PHPUnit\Framework\TestCase;

final class ClassLoadTest extends TestCase{
    public function testClassLoads() : void{
        self::assertTrue(class_exists(\kim\present\factory\skin\SkinFactory::class));
    }
}
