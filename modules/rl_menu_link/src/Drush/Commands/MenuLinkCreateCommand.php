<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_menu_link\Command\MenuLinkCreateCommand as BaseMenuLinkCreateCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:menu-link:create available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:menu-link:create',
  description: '[YAML] Create a new menu link A/B test experiment.',
  aliases: ['rl-mlc'],
)]
final class MenuLinkCreateCommand extends BaseMenuLinkCreateCommand {

  use AutowireTrait;

}
