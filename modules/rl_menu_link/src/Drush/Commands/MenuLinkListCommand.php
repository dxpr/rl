<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_menu_link\Command\MenuLinkListCommand as BaseMenuLinkListCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:menu-link:list available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:menu-link:list',
  description: '[YAML] List all menu link experiments with their plugin IDs and language scope.',
  aliases: ['rl-mll'],
)]
final class MenuLinkListCommand extends BaseMenuLinkListCommand {

  use AutowireTrait;

}
