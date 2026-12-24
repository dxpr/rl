<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlExperimentUpdateCommand as BaseRlExperimentUpdateCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:experiment:update available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:experiment:update',
  description: '[YAML] Update experiment name or module.',
  aliases: ['rl-eu'],
)]
final class RlExperimentUpdateCommand extends BaseRlExperimentUpdateCommand {

  use AutowireTrait;

}
