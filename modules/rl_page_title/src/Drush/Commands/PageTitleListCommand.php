<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_page_title\Command\PageTitleListCommand as BasePageTitleListCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:page-title:list available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:page-title:list',
  description: '[YAML] List all page title experiments with their target paths and language scope.',
  aliases: ['rl-ptl'],
)]
final class PageTitleListCommand extends BasePageTitleListCommand {

  use AutowireTrait;

}
