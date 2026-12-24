<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Gets historical trends for an experiment.
 */
#[AsCommand(
  name: 'rl:trends',
  description: 'Get historical trends for an experiment.',
  aliases: ['rlt'],
)]
class RlTrendsCommand extends RlAnalyticsCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The experiment ID')
      ->addOption('period', NULL, InputOption::VALUE_REQUIRED, 'Aggregation period: daily, weekly, monthly (default: weekly)', 'weekly')
      ->addOption('periods', NULL, InputOption::VALUE_REQUIRED, 'Number of periods to return (default: 8)', '8')
      ->addRowFormatOptions()
      ->addExamples([
        'rl:trends ab_test_headline_variants' => 'Get weekly trends',
        'rl:trends mock_10_arm_test --period=daily --periods=14 --format=json' => 'Get 14 days of daily data',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function executeAnalytics(InputInterface $input, OutputInterface $output): int {
    $data = $this->analyzer->getTrends(
      (string) $input->getArgument('experimentId'),
      (string) $input->getOption('period'),
      (int) $input->getOption('periods'),
    );
    return $this->renderRows($input, $output, $data['data'], [
      'period' => 'Period',
      'impressions' => 'Impressions',
      'conversions' => 'Conversions',
      'rate' => 'Rate (%)',
      'change_pct' => 'Change (%)',
    ]);
  }

}
