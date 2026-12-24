<?php

declare(strict_types=1);

namespace Drupal\rl\Drush\Commands;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\rl\Command\RlSetupAiCommand as BaseRlSetupAiCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes rl:setup-ai available to Drush 13.
 *
 * Drush 13 discovers commands in src/Drush/Commands; Drupal core's `dr` CLI
 * uses the parent class in src/Command.
 */
#[AsCommand(
  name: 'rl:setup-ai',
  description: '[YAML] Installs RL AI skill files (parent module + all enabled rl_* submodules) so coding assistants can discover rl:* commands and A/B testing workflows.',
  aliases: ['rl-sa'],
)]
final class RlSetupAiCommand extends BaseRlSetupAiCommand {

  use AutowireTrait;

}
