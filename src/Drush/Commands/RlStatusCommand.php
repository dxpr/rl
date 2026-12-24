<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlStatusCommand as BaseRlStatusCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:status available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:status',
  description: 'Get detailed status of a specific experiment.',
  aliases: ['rlst'],
)]
final class RlStatusCommand extends BaseRlStatusCommand {

  use AutowireTrait;

}
