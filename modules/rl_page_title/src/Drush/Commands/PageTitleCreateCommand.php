<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_page_title\Command\PageTitleCreateCommand as BasePageTitleCreateCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:page-title:create available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:page-title:create',
  description: '[YAML] Create a new page title A/B test experiment.',
  aliases: ['rl-ptc'],
)]
final class PageTitleCreateCommand extends BasePageTitleCreateCommand {

  use AutowireTrait;

}
