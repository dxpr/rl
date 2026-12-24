<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_menu_link\Command\MenuLinkGetCommand as BaseMenuLinkGetCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:menu-link:get available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:menu-link:get',
  description: '[YAML] Show full details for one menu link experiment, including variants and live RL stats.',
  aliases: ['rl-mlg'],
)]
final class MenuLinkGetCommand extends BaseMenuLinkGetCommand {

  use AutowireTrait;

}
