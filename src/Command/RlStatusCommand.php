<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Gets the detailed status of a specific experiment.
 */
#[AsCommand(
  name: 'rl:status',
  description: 'Get detailed status of a specific experiment.',
  aliases: ['rlst'],
)]
class RlStatusCommand extends RlAnalyticsCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The experiment ID')
      ->addOption('format', NULL, InputOption::VALUE_REQUIRED, 'Output format: json, yaml (default: yaml)', 'yaml')
      ->addExamples([
        'rl:status ab_test_button_color' => 'Get status of button color test',
        'rl:status ai_sorting-help_center_categories-block_1 --format=json' => 'Get detailed status as JSON',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function executeAnalytics(InputInterface $input, OutputInterface $output): int {
    return $this->renderStructured($input, $output, $this->analyzer->getStatus((string) $input->getArgument('experimentId')));
  }

}
