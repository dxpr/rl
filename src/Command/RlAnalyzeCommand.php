<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Gets a full analysis with insights (status plus performance).
 */
#[AsCommand(
  name: 'rl:analyze',
  description: 'Get full analysis with insights (wrapper combining status + performance).',
  aliases: ['rla'],
)]
class RlAnalyzeCommand extends RlAnalyticsCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The experiment ID')
      ->addOption('format', NULL, InputOption::VALUE_REQUIRED, 'Output format: json, yaml (default: yaml)', 'yaml')
      ->addExamples([
        'rl:analyze ab_test_button_color' => 'Get full analysis with recommendations',
        'rl:analyze mock_10_arm_test --format=json' => 'Get analysis as JSON',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function executeAnalytics(InputInterface $input, OutputInterface $output): int {
    $experimentId = (string) $input->getArgument('experimentId');
    $status = $this->analyzer->getStatus($experimentId);
    $performance = $this->analyzer->getPerformance($experimentId, 10);

    return $this->renderStructured($input, $output, [
      'experiment' => $status['experiment'],
      'status' => $status['status'],
      'summary' => $status['summary'],
      'value_generated' => $status['value_generated'],
      'top_performers' => array_slice($performance['arms'], 0, 5),
      'insights' => $performance['insights'],
      'recommendation' => $this->generateRecommendation($status, $performance),
    ]);
  }

  /**
   * Generates a human-readable recommendation based on experiment data.
   */
  protected function generateRecommendation(array $status, array $performance): string {
    $confidence = $status['status']['top_performer_confidence'] ?? 0;
    $phase = $status['status']['phase'] ?? 'exploration';
    $additionalConversions = $status['value_generated']['additional_conversions_from_optimization'] ?? 0;

    if ($confidence > 0.95) {
      $winner = $performance['arms'][0]['label'] ?? 'top performer';
      return "Experiment is conclusive. Consider implementing '{$winner}' as the default. " .
        "Thompson Sampling has already generated {$additionalConversions} additional conversions.";
    }

    if ($confidence > 0.8) {
      return "Strong signal emerging. Continue monitoring for 1-2 more weeks to confirm. " .
        "Current optimization has generated {$additionalConversions} additional conversions.";
    }

    if ($phase === 'learning') {
      return "Learning in progress. The system is identifying promising variants. " .
        "Allow more time for data collection.";
    }

    return "Exploration phase. Continue collecting data to identify performance patterns.";
  }

}
