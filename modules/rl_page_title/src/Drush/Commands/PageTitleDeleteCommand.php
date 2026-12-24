<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_page_title\Command\PageTitleDeleteCommand as BasePageTitleDeleteCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:page-title:delete available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:page-title:delete',
  description: '[YAML] Delete a page title experiment AND purge its RL analytics (turns, rewards, snapshots, registry).',
  aliases: ['rl-ptd'],
)]
final class PageTitleDeleteCommand extends BasePageTitleDeleteCommand {

  use AutowireTrait;

}
