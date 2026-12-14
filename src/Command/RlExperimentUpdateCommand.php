<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Updates an existing experiment's metadata.
 */
#[AsCommand(
  name: 'rl:experiment:update',
  description: '[YAML] Update experiment name or module.',
  aliases: ['rl-eu'],
)]
class RlExperimentUpdateCommand extends RlExperimentCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The experiment ID to update')
      ->addOption('module', NULL, InputOption::VALUE_REQUIRED, 'New owning module')
      ->addOption('name', NULL, InputOption::VALUE_REQUIRED, 'New human-readable name')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without making changes')
      ->addExamples([
        'rl:experiment:update ab_test_cta --name="Updated CTA Test"' => 'Rename an experiment',
        'rl-eu ab_test_cta --module=other_module' => 'Change owning module',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->updateExperiment(
      (string) $input->getArgument('experimentId'),
      $input->getOption('module'),
      $input->getOption('name'),
      (bool) $input->getOption('dry-run'),
    ));
    return self::SUCCESS;
  }

  /**
   * Updates the experiment and returns the YAML response.
   */
  protected function updateExperiment(string $experimentId, ?string $module, ?string $name, bool $dryRun): string {
    $this->switchToAdmin();

    if (!$this->experimentRegistry->isRegistered($experimentId)) {
      return $this->error(
        sprintf('Experiment "%s" not found.', $experimentId),
        ['Use rl:list to see all experiments.']
      );
    }

    $fields = [];
    if ($module !== NULL) {
      $fields['module'] = $module;
    }
    if ($name !== NULL) {
      $fields['experiment_name'] = $name;
    }

    if (empty($fields)) {
      return $this->error('Nothing to update. Provide --module and/or --name.');
    }

    if ($dryRun) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'update',
        'experiment_id' => $experimentId,
        'changes' => $fields,
      ]);
    }

    $this->database->update('rl_experiment_registry')
      ->fields($fields)
      ->condition('experiment_id', $experimentId)
      ->execute();

    return $this->success(
      sprintf('Experiment "%s" updated.', $experimentId),
      ['changes' => $fields]
    );
  }

}
