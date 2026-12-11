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

namespace Austral\ToolsBundle\Tests\Fixtures;

use Psr\Log\AbstractLogger;

/**
 * A logger that keeps the messages, their placeholders replaced by the scalar values of the context.
 */
final class RecordingLogger extends AbstractLogger
{
  /**
   * @var list<string>
   */
  public array $messages = [];

  /**
   * log
   * $message without a native type: compatible with psr/log 1 (lowest dependencies) to 3.
   *
   * @param mixed                $level
   * @param string|\Stringable   $message
   * @param array<string, mixed> $context
   *
   * @return void
   */
  public function log($level, $message, array $context = []): void
  {
    $replacements = [];
    foreach ($context as $key => $value)
    {
      if (\is_scalar($value) || $value instanceof \Stringable)
      {
        $replacements['{'.$key.'}'] = (string) $value;
      }
    }
    $this->messages[] = strtr((string) $message, $replacements);
  }
}
