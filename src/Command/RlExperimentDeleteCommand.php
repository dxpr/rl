<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Deletes an experiment and all its data.
 */
#[AsCommand(
  name: 'rl:experiment:delete',
  description: '[YAML] Delete an experiment and all associated data (turns, rewards, snapshots).',
  aliases: ['rl-ed'],
)]
class RlExperimentDeleteCommand extends RlExperimentCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The experiment ID to delete')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview what would be deleted')
      ->addExamples([
        'rl:experiment:delete ab_test_cta' => 'Delete an experiment',
        'rl-ed old_test --dry-run' => 'Preview deletion',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->deleteExperiment(
      (string) $input->getArgument('experimentId'),
      (bool) $input->getOption('dry-run'),
    ));
    return self::SUCCESS;
  }

  /**
   * Deletes the experiment and returns the YAML response.
   */
  protected function deleteExperiment(string $experimentId, bool $dryRun): string {
    $this->switchToAdmin();

    if (!$this->experimentRegistry->isRegistered($experimentId)) {
      return $this->error(
        sprintf('Experiment "%s" not found.', $experimentId),
        ['Use rl:list to see all experiments.']
      );
    }

    // Count data that would be deleted.
    $armCount = (int) $this->database->select('rl_arm_data', 'a')
      ->condition('experiment_id', $experimentId)
      ->countQuery()
      ->execute()
      ->fetchField();

    $snapshotCount = (int) $this->database->select('rl_arm_snapshots', 's')
      ->condition('experiment_id', $experimentId)
      ->countQuery()
      ->execute()
      ->fetchField();

    if ($dryRun) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'delete',
        'experiment_id' => $experimentId,
        'data_to_delete' => [
          'arms' => $armCount,
          'snapshots' => $snapshotCount,
          'tables' => ['rl_arm_data', 'rl_experiment_totals', 'rl_arm_snapshots', 'rl_experiment_registry'],
        ],
      ]);
    }

    $transaction = $this->database->startTransaction();
    try {
      foreach (['rl_arm_data', 'rl_experiment_totals', 'rl_arm_snapshots', 'rl_experiment_registry'] as $table) {
        $this->database->delete($table)
          ->condition('experiment_id', $experimentId)
          ->execute();
      }
    }
    catch (\Exception $e) {
      $transaction->rollBack();
      return $this->error(
        sprintf('Failed to delete experiment "%s": %s', $experimentId, $e->getMessage())
      );
    }

    return $this->success(
      sprintf('Experiment "%s" deleted.', $experimentId),
      [
        'deleted' => [
          'arms' => $armCount,
          'snapshots' => $snapshotCount,
        ],
      ]
    );
  }

}
