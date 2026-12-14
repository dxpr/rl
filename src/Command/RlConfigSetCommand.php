<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Sets an RL configuration value.
 */
#[AsCommand(
  name: 'rl:config:set',
  description: '[YAML] Set an RL configuration value with validation.',
  aliases: ['rl-cs'],
)]
class RlConfigSetCommand extends RlConfigCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('key', InputArgument::REQUIRED, 'Setting key')
      ->addArgument('value', InputArgument::REQUIRED, 'New value')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without making changes')
      ->addExamples([
        'rl:config:set debug_mode 1' => 'Enable debug mode',
        'rl:config:set event_log_max_rows 500000' => 'Set max log rows',
        'rl-cs chart_line_threshold 15 --dry-run' => 'Preview change',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->setSetting(
      (string) $input->getArgument('key'),
      (string) $input->getArgument('value'),
      (bool) $input->getOption('dry-run'),
    ));
    return self::SUCCESS;
  }

  /**
   * Sets the value and returns the YAML response.
   */
  protected function setSetting(string $key, string $value, bool $dryRun): string {
    if (!isset(self::SETTINGS_SCHEMA[$key])) {
      return $this->unknownSetting($key);
    }

    $schema = self::SETTINGS_SCHEMA[$key];
    $normalized = $this->normalizeValue($value, $schema);

    if ($normalized === NULL) {
      return $this->error(sprintf('Invalid value "%s" for %s (type: %s).', $value, $key, $schema['type']));
    }

    // Range validation.
    if ($schema['type'] === 'integer') {
      if (isset($schema['min']) && $normalized < $schema['min']) {
        return $this->error(sprintf('Value %d is below minimum %d for "%s".', $normalized, $schema['min'], $key));
      }
      if (isset($schema['max']) && $normalized > $schema['max']) {
        return $this->error(sprintf('Value %d exceeds maximum %d for "%s".', $normalized, $schema['max'], $key));
      }
    }

    $config = $this->configFactory->get('rl.settings');
    $oldValue = $config->get($key) ?? $schema['default'];

    if ($dryRun) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'config:set',
        'key' => $key,
        'old_value' => $oldValue,
        'new_value' => $normalized,
      ]);
    }

    $this->configFactory->getEditable('rl.settings')
      ->set($key, $normalized)
      ->save();

    return $this->success(
      sprintf('Setting "%s" updated.', $key),
      [
        'key' => $key,
        'old_value' => $oldValue,
        'new_value' => $normalized,
      ]
    );
  }

}
