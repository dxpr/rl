<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlListCommand as BaseRlListCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:list available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:list',
  description: 'List all RL experiments with summary statistics.',
  aliases: ['rll'],
)]
final class RlListCommand extends BaseRlListCommand {

  use AutowireTrait;

}
