<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlAnalyzeCommand as BaseRlAnalyzeCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:analyze available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:analyze',
  description: 'Get full analysis with insights (wrapper combining status + performance).',
  aliases: ['rla'],
)]
final class RlAnalyzeCommand extends BaseRlAnalyzeCommand {

  use AutowireTrait;

}
