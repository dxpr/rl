<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlTrendsCommand as BaseRlTrendsCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:trends available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:trends',
  description: 'Get historical trends for an experiment.',
  aliases: ['rlt'],
)]
final class RlTrendsCommand extends BaseRlTrendsCommand {

  use AutowireTrait;

}
