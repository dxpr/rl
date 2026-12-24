<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_menu_link\Command\MenuLinkDeleteCommand as BaseMenuLinkDeleteCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:menu-link:delete available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:menu-link:delete',
  description: '[YAML] Delete a menu link experiment AND purge its RL analytics.',
  aliases: ['rl-mld'],
)]
final class MenuLinkDeleteCommand extends BaseMenuLinkDeleteCommand {

  use AutowireTrait;

}
