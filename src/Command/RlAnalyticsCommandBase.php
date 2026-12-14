<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Drupal\rl\Exception\ExperimentNotFoundException;
use Drupal\rl\Service\RlAnalyzerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the RL experiment analytics commands.
 *
 * These commands provide AI-friendly access to experiment data,
 * performance metrics, and actionable insights.
 */
abstract class RlAnalyticsCommandBase extends RlCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'rl.analyzer')]
    protected RlAnalyzerInterface $analyzer,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    try {
      return $this->executeAnalytics($input, $output);
    }
    catch (ExperimentNotFoundException $e) {
      return $this->fail($output, $e->getMessage());
    }
  }

  /**
   * Executes the command.
   *
   * @return int
   *   The exit code.
   *
   * @throws \Drupal\rl\Exception\ExperimentNotFoundException
   *   When the experiment does not exist.
   */
  abstract protected function executeAnalytics(InputInterface $input, OutputInterface $output): int;

}
