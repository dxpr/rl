<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlExperimentCreateCommand as BaseRlExperimentCreateCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:experiment:create available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:experiment:create',
  description: '[YAML] Register a new RL experiment.',
  aliases: ['rl-ec'],
)]
final class RlExperimentCreateCommand extends BaseRlExperimentCreateCommand {

  use AutowireTrait;

}
