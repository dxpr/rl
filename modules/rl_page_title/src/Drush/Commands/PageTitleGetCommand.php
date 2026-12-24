<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl_page_title\Command\PageTitleGetCommand as BasePageTitleGetCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:page-title:get available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:page-title:get',
  description: '[YAML] Show full details for one page title experiment, including variants and live RL stats.',
  aliases: ['rl-ptg'],
)]
final class PageTitleGetCommand extends BasePageTitleGetCommand {

  use AutowireTrait;

}
