<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlConfigSetCommand as BaseRlConfigSetCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:config:set available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:config:set',
  description: '[YAML] Set an RL configuration value with validation.',
  aliases: ['rl-cs'],
)]
final class RlConfigSetCommand extends BaseRlConfigSetCommand {

  use AutowireTrait;

}
