<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Exports complete experiment data for deep analysis.
 */
#[AsCommand(
  name: 'rl:export',
  description: 'Export complete experiment data for deep analysis.',
  aliases: ['rle'],
)]
class RlExportCommand extends RlAnalyticsCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The experiment ID')
      ->addOption('snapshots', NULL, InputOption::VALUE_NONE, 'Include historical snapshots')
      ->addOption('format', NULL, InputOption::VALUE_REQUIRED, 'Output format: json, yaml (default: json)', 'json')
      ->addExamples([
        'rl:export ab_test_button_color' => 'Export experiment data as JSON',
        'rl:export mock_10_arm_test --snapshots > export.json' => 'Export with snapshots to file',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function executeAnalytics(InputInterface $input, OutputInterface $output): int {
    return $this->renderStructured($input, $output, $this->analyzer->export(
      (string) $input->getArgument('experimentId'),
      (bool) $input->getOption('snapshots'),
    ));
  }

}
