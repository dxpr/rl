<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlEventLogClearCommand as BaseRlEventLogClearCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:event-log:clear available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:event-log:clear',
  description: '[YAML] Delete all historical snapshots from rl_arm_snapshots.',
  aliases: ['rl-elc'],
)]
final class RlEventLogClearCommand extends BaseRlEventLogClearCommand {

  use AutowireTrait;

}
