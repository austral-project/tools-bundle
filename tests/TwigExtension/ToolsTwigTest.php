<?php

/*
 * This file is part of the Austral Tools Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\ToolsBundle\Tests\TwigExtension;

use Austral\ToolsBundle\Tests\TestUsedClass\ChildClass;
use Austral\ToolsBundle\Tests\TestUsedClass\ImplementsChild;
use Austral\ToolsBundle\Tests\TestUsedClass\MyInterface;
use Austral\ToolsBundle\Tests\TestUsedClass\ParentClass;
use Austral\ToolsBundle\TwigExtension\ToolsTwig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * The Twig test "instanceof" is rendered by a real Twig environment, as in a template.
 */
#[CoversClass(ToolsTwig::class)]
final class ToolsTwigTest extends TestCase
{
  /**
   * instanceOfCases
   *
   * @return iterable<string, array{mixed, object|string, bool}>
   */
  public static function instanceOfCases(): iterable
  {
    yield 'object of the class' => [new ParentClass(), ParentClass::class, true];
    yield 'object of a child class' => [new ChildClass(), ParentClass::class, true];
    yield 'object of the interface' => [new ImplementsChild(), MyInterface::class, true];
    yield 'object compared with an object' => [new ChildClass(), new ParentClass(), true];
    yield 'object of another class' => [new ImplementsChild(), ParentClass::class, false];
    yield 'object of the parent class' => [new ParentClass(), ChildClass::class, false];
    yield 'array' => [[new ParentClass()], ParentClass::class, false];
    yield 'string' => ['text', ParentClass::class, false];
    yield 'class name' => [ParentClass::class, ParentClass::class, false];
    yield 'null' => [null, ParentClass::class, false];
    yield 'unknown class' => [new ParentClass(), 'Austral\ToolsBundle\Tests\TestUsedClass\UnknownClass', false];
    // The only kind of object accepted before 4.0
    yield 'iterable object' => [new \ArrayObject(), \ArrayObject::class, true];
    yield 'iterable object and unknown class' => [new \ArrayObject(), 'Austral\ToolsBundle\Tests\TestUsedClass\UnknownClass', false];
  }

  /**
   * testInstanceOf
   *
   * @param mixed         $value
   * @param object|string $class
   * @param bool          $expected
   *
   * @return void
   */
  #[DataProvider('instanceOfCases')]
  public function testInstanceOf(mixed $value, object|string $class, bool $expected): void
  {
    $this->assertSame($expected ? 'yes' : 'no', $this->render("{{ value is instanceof(class) ? 'yes' : 'no' }}", $value, $class));
    $this->assertSame($expected ? 'no' : 'yes', $this->render("{{ value is not instanceof(class) ? 'yes' : 'no' }}", $value, $class));
  }

  /**
   * render
   *
   * @param string        $template
   * @param mixed         $value
   * @param object|string $class
   *
   * @return string
   */
  private function render(string $template, mixed $value, object|string $class): string
  {
    $twig = new Environment(new ArrayLoader(['test.html.twig' => $template]), ['strict_variables' => true]);
    $twig->addExtension(new ToolsTwig(sys_get_temp_dir()));

    return $twig->render('test.html.twig', ['value' => $value, 'class' => $class]);
  }
}
