<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlExportCommand as BaseRlExportCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:export available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:export',
  description: 'Export complete experiment data for deep analysis.',
  aliases: ['rle'],
)]
final class RlExportCommand extends BaseRlExportCommand {

  use AutowireTrait;

}
