<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlConfigGetCommand as BaseRlConfigGetCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:config:get available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:config:get',
  description: '[YAML] Get RL configuration values with schema metadata.',
  aliases: ['rl-cg'],
)]
final class RlConfigGetCommand extends BaseRlConfigGetCommand {

  use AutowireTrait;

}
