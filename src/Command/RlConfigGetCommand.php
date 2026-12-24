<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Gets one or all RL settings.
 */
#[AsCommand(
  name: 'rl:config:get',
  description: '[YAML] Get RL configuration values with schema metadata.',
  aliases: ['rl-cg'],
)]
class RlConfigGetCommand extends RlConfigCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('key', InputArgument::OPTIONAL, 'Setting key (omit to get all)', '')
      ->addExamples([
        'rl:config:get' => 'Get all settings',
        'rl:config:get debug_mode' => 'Get a specific setting',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->getSettings((string) $input->getArgument('key')));
    return self::SUCCESS;
  }

  /**
   * Returns the YAML response for one or all settings.
   */
  protected function getSettings(string $key): string {
    $config = $this->configFactory->get('rl.settings');

    if ($key !== '') {
      if (!isset(self::SETTINGS_SCHEMA[$key])) {
        return $this->unknownSetting($key);
      }

      $schema = self::SETTINGS_SCHEMA[$key];
      $value = $config->get($key) ?? $schema['default'];

      return $this->yaml([
        'key' => $key,
        'value' => $value,
        'type' => $schema['type'],
        'default' => $schema['default'],
        'description' => $schema['description'],
      ]);
    }

    $settings = [];
    foreach (self::SETTINGS_SCHEMA as $settingKey => $schema) {
      $settings[$settingKey] = [
        'value' => $config->get($settingKey) ?? $schema['default'],
        'type' => $schema['type'],
        'default' => $schema['default'],
        'description' => $schema['description'],
      ];
    }

    return $this->yaml(['settings' => $settings]);
  }

}
