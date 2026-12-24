<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_menu_link\Command\MenuLinkUpdateCommand as BaseMenuLinkUpdateCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:menu-link:update available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:menu-link:update',
  description: '[YAML] Update an existing menu link experiment.',
  aliases: ['rl-mlu'],
)]
final class MenuLinkUpdateCommand extends BaseMenuLinkUpdateCommand {

  use AutowireTrait;

}
