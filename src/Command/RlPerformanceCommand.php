<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Gets arm-level performance data with human-readable labels.
 */
#[AsCommand(
  name: 'rl:performance',
  description: 'Get arm-level performance data with human-readable labels.',
  aliases: ['rlp', 'rl:perf'],
)]
class RlPerformanceCommand extends RlAnalyticsCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The experiment ID')
      ->addOption('limit', NULL, InputOption::VALUE_REQUIRED, 'Maximum arms to return (default: 20)', '20')
      ->addOption('sort', NULL, InputOption::VALUE_REQUIRED, 'Sort by: rate, impressions, conversions (default: rate)', 'rate')
      ->addRowFormatOptions()
      ->addExamples([
        'rl:performance mock_10_arm_test' => 'Get arm performance',
        'rl:perf ai_sorting-help_center_categories-block_1 --limit=10 --format=json' => 'Get top 10 performers as JSON',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function executeAnalytics(InputInterface $input, OutputInterface $output): int {
    $data = $this->analyzer->getPerformance(
      (string) $input->getArgument('experimentId'),
      (int) $input->getOption('limit'),
      (string) $input->getOption('sort'),
    );
    return $this->renderRows($input, $output, $data['arms'], [
      'arm_id' => 'Arm ID',
      'label' => 'Label',
      'impressions' => 'Impressions',
      'conversions' => 'Conversions',
      'conversion_rate' => 'Rate (%)',
      'conversion_score' => 'Score (%)',
      'traffic_share_pct' => 'Traffic (%)',
      'vs_average' => 'vs Avg',
      'confidence' => 'Confidence',
    ], [
      'label', 'impressions', 'conversions',
      'conversion_rate', 'traffic_share_pct', 'vs_average',
    ]);
  }

}
