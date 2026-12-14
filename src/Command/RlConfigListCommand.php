<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Lists all RL settings with current values and schema.
 */
#[AsCommand(
  name: 'rl:config:list',
  description: '[YAML] List all RL settings with current values, types, and descriptions.',
  aliases: ['rl-cl'],
)]
class RlConfigListCommand extends RlConfigCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addExamples([
      'rl:config:list' => 'List all settings',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $config = $this->configFactory->get('rl.settings');
    $items = [];

    foreach (self::SETTINGS_SCHEMA as $key => $schema) {
      $current = $config->get($key) ?? $schema['default'];
      $item = [
        'key' => $key,
        'value' => $current,
        'default' => $schema['default'],
        'type' => $schema['type'],
        'description' => $schema['description'],
      ];
      if (isset($schema['min'])) {
        $item['min'] = $schema['min'];
      }
      if (isset($schema['max'])) {
        $item['max'] = $schema['max'];
      }
      $items[] = $item;
    }

    $output->writeln($this->successList($items));
    return self::SUCCESS;
  }

}
