<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Creates a new experiment.
 */
#[AsCommand(
  name: 'rl:experiment:create',
  description: '[YAML] Register a new RL experiment.',
  aliases: ['rl-ec'],
)]
class RlExperimentCreateCommand extends RlExperimentCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'Unique experiment ID (e.g., ab_test_button_color)')
      ->addOption('module', NULL, InputOption::VALUE_REQUIRED, 'Owning module (default: custom)', 'custom')
      ->addOption('name', NULL, InputOption::VALUE_REQUIRED, 'Human-readable experiment name')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without making changes')
      ->addExamples([
        'rl:experiment:create ab_test_cta --module=my_module --name="CTA Button Test"' => 'Create a new experiment',
        'rl-ec hero_banner_test --dry-run' => 'Preview creation',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->createExperiment(
      (string) $input->getArgument('experimentId'),
      (string) ($input->getOption('module') ?? 'custom'),
      $input->getOption('name'),
      (bool) $input->getOption('dry-run'),
    ));
    return self::SUCCESS;
  }

  /**
   * Creates the experiment and returns the YAML response.
   */
  protected function createExperiment(string $experimentId, string $module, ?string $name, bool $dryRun): string {
    $this->switchToAdmin();

    if ($this->experimentRegistry->isRegistered($experimentId)) {
      return $this->error(
        sprintf('Experiment "%s" already exists.', $experimentId),
        ['Use rl:experiment:update to modify it, or rl:list to see all experiments.']
      );
    }

    $name = $name ?? $experimentId;

    if ($dryRun) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'create',
        'experiment' => [
          'id' => $experimentId,
          'module' => $module,
          'name' => $name,
        ],
      ]);
    }

    $this->experimentRegistry->register($experimentId, $module, $name);

    return $this->success(
      sprintf('Experiment "%s" created.', $experimentId),
      [
        'experiment' => [
          'id' => $experimentId,
          'module' => $module,
          'name' => $name,
        ],
      ]
    );
  }

}
