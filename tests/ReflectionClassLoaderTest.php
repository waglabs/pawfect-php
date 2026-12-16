<?php

declare(strict_types=1);
/*
 * This file is part of waglabs/pawfect-php.
 *
 * (C) 2021 Wag Labs, Inc.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

namespace WagLabs\PawfectPHP\Tests;

use Mockery;
use PHPUnit\Framework\TestCase;
use Roave\BetterReflection\BetterReflection;
use RuntimeException;
use SplFileInfo;
use WagLabs\PawfectPHP\Exceptions\NoSupportedClassesFoundInFile;
use WagLabs\PawfectPHP\ReflectionClass;
use WagLabs\PawfectPHP\ReflectionClassLoader;

/**
 * Class ReflectionClassLoaderTest
 * @package WagLabs\PawfectPHP\Tests
 * @author  Andrew Breksa <andrew.breksa@wagwalking.com>
 */
class ReflectionClassLoaderTest extends TestCase
{
    public function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function testLoad(): void
    {
        $locator               = (new BetterReflection())->astLocator();
        $reflectionClassLoader = new ReflectionClassLoader($locator);

        $splFileInfo = new SplFileInfo(__FILE__);

        $reflectionClass = $reflectionClassLoader->load($splFileInfo);

        self::assertInstanceOf(ReflectionClass::class, $reflectionClass);

        $reflectionClass = $reflectionClassLoader->load($splFileInfo);

        self::assertInstanceOf(ReflectionClass::class, $reflectionClass);

        self::assertContains(\PHPUnit\Framework\TestCase::class, $reflectionClass->getUses());
    }

    public function testGetUsesListsOnlyImportedClasses(): void
    {
        $reflectionClassLoader = new ReflectionClassLoader((new BetterReflection())->astLocator());

        $reflectionClass = $reflectionClassLoader->load(new SplFileInfo(__DIR__ . '/../examples/Source/ClassWithImports.php'));

        self::assertSame(
            [
                'ArrayObject',
                'DateTimeInterface',
                \Psr\Container\ContainerInterface::class,
                \Psr\Container\NotFoundExceptionInterface::class,
                ReflectionClass::class,
            ],
            $reflectionClass->getUses()
        );
    }

    public function testGetUsesReadsTheNamespaceBlockThatHoldsTheClass(): void
    {
        $reflectionClassLoader = new ReflectionClassLoader((new BetterReflection())->astLocator());

        $reflectionClass = $reflectionClassLoader->load(new SplFileInfo(__DIR__ . '/../examples/Source/ClassInRepeatedNamespace.php'));

        self::assertSame([\DateTimeImmutable::class], $reflectionClass->getUses());
    }

    public function testGetUsesIsEmptyForAnInternalClass(): void
    {
        $reflectionClassLoader = new ReflectionClassLoader((new BetterReflection())->astLocator());

        self::assertSame([], $reflectionClassLoader->loadFromFqn(\ArrayObject::class)->getUses());
    }

    public function testLoadAnonymousClass(): void
    {
        $locator               = (new BetterReflection())->astLocator();
        $reflectionClassLoader = new ReflectionClassLoader($locator);

        $splFileInfo = new SplFileInfo(__DIR__ . '/../examples/Source/anonymous_class.php');

        $this->expectException(NoSupportedClassesFoundInFile::class);
        $reflectionClassLoader->load($splFileInfo);
    }

    public function testLoadEmptyFilepath(): void
    {
        $locator               = (new BetterReflection())->astLocator();
        $reflectionClassLoader = new ReflectionClassLoader($locator);

        $splFileInfo = new SplFileInfo('');

        $this->expectException(RuntimeException::class);
        $reflectionClassLoader->load($splFileInfo);
    }

    public function testLoadNoCache(): void
    {
        $locator               = (new BetterReflection())->astLocator();
        $reflectionClassLoader = new ReflectionClassLoader($locator);

        $splFileInfo = new SplFileInfo(__FILE__);

        $reflectionClass = $reflectionClassLoader->load($splFileInfo);

        self::assertInstanceOf(ReflectionClass::class, $reflectionClass);

        $reflectionClass = $reflectionClassLoader->load($splFileInfo, false);

        self::assertInstanceOf(ReflectionClass::class, $reflectionClass);

        self::assertContains(\PHPUnit\Framework\TestCase::class, $reflectionClass->getUses());
    }

    public function testLoadNoClasses(): void
    {
        $locator               = (new BetterReflection())->astLocator();
        $reflectionClassLoader = new ReflectionClassLoader($locator);

        $splFileInfo = new SplFileInfo(__DIR__ . '/../bin/pawfect-php');

        $this->expectExceptionMessage('unable to load a single named class from ' . __DIR__ . '/../bin/pawfect-php');

        $reflectionClassLoader->load($splFileInfo);
    }
}
