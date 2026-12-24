<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlExperimentDeleteCommand as BaseRlExperimentDeleteCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:experiment:delete available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:experiment:delete',
  description: '[YAML] Delete an experiment and all associated data (turns, rewards, snapshots).',
  aliases: ['rl-ed'],
)]
final class RlExperimentDeleteCommand extends BaseRlExperimentDeleteCommand {

  use AutowireTrait;

}
