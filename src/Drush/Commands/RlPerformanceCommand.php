<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlPerformanceCommand as BaseRlPerformanceCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:performance available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:performance',
  description: 'Get arm-level performance data with human-readable labels.',
  aliases: ['rlp', 'rl:perf'],
)]
final class RlPerformanceCommand extends BaseRlPerformanceCommand {

  use AutowireTrait;

}
