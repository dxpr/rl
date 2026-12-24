<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlConfigResetCommand as BaseRlConfigResetCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:config:reset available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:config:reset',
  description: '[YAML] Reset all RL settings to their default values.',
  aliases: ['rl-cr'],
)]
final class RlConfigResetCommand extends BaseRlConfigResetCommand {

  use AutowireTrait;

}
