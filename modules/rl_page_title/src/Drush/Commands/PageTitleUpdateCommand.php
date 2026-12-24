<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_page_title\Command\PageTitleUpdateCommand as BasePageTitleUpdateCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:page-title:update available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:page-title:update',
  description: '[YAML] Update an existing page title experiment.',
  aliases: ['rl-ptu'],
)]
final class PageTitleUpdateCommand extends BasePageTitleUpdateCommand {

  use AutowireTrait;

}
