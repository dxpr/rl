<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Resets all RL settings to defaults.
 */
#[AsCommand(
  name: 'rl:config:reset',
  description: '[YAML] Reset all RL settings to their default values.',
  aliases: ['rl-cr'],
)]
class RlConfigResetCommand extends RlConfigCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without making changes')
      ->addExamples([
        'rl:config:reset' => 'Reset all settings',
        'rl-cr --dry-run' => 'Preview reset',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->resetSettings((bool) $input->getOption('dry-run')));
    return self::SUCCESS;
  }

  /**
   * Resets the settings and returns the YAML response.
   */
  protected function resetSettings(bool $dryRun): string {
    $config = $this->configFactory->get('rl.settings');
    $changes = [];

    foreach (self::SETTINGS_SCHEMA as $key => $schema) {
      $current = $config->get($key);
      if ($current !== $schema['default']) {
        $changes[$key] = [
          'from' => $current,
          'to' => $schema['default'],
        ];
      }
    }

    if (empty($changes)) {
      return $this->success('All settings are already at default values.');
    }

    if ($dryRun) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'config:reset',
        'changes' => $changes,
      ]);
    }

    $editable = $this->configFactory->getEditable('rl.settings');
    foreach (self::SETTINGS_SCHEMA as $key => $schema) {
      $editable->set($key, $schema['default']);
    }
    $editable->save();

    return $this->success('All settings reset to defaults.', ['changes' => $changes]);
  }

}
