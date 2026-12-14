<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Lists all RL experiments with summary statistics.
 */
#[AsCommand(
  name: 'rl:list',
  description: 'List all RL experiments with summary statistics.',
  aliases: ['rll'],
)]
class RlListCommand extends RlAnalyticsCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addRowFormatOptions()
      ->addExamples([
        'rl:list' => 'List all experiments',
        'rl:list --format=json' => 'Get experiments as JSON for AI processing',
        'rl:list --format=yaml' => 'Get experiments as YAML',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function executeAnalytics(InputInterface $input, OutputInterface $output): int {
    $data = $this->analyzer->listExperiments();
    return $this->renderRows($input, $output, $data['experiments'], [
      'id' => 'ID',
      'name' => 'Name',
      'source' => 'Source',
      'status' => 'Status',
      'arms' => 'Arms',
      'impressions' => 'Impressions',
      'conversions' => 'Conversions',
      'conversion_rate' => 'Rate (%)',
    ], ['id', 'name', 'status', 'arms', 'impressions', 'conversions', 'conversion_rate']);
  }

}
