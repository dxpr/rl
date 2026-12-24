<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlConfigListCommand as BaseRlConfigListCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:config:list available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:config:list',
  description: '[YAML] List all RL settings with current values, types, and descriptions.',
  aliases: ['rl-cl'],
)]
final class RlConfigListCommand extends BaseRlConfigListCommand {

  use AutowireTrait;

}
