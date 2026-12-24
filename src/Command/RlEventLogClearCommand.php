<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Clears all event log snapshots.
 */
#[AsCommand(
  name: 'rl:event-log:clear',
  description: '[YAML] Delete all historical snapshots from rl_arm_snapshots.',
  aliases: ['rl-elc'],
)]
class RlEventLogClearCommand extends RlConfigCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without making changes')
      ->addExamples([
        'rl:event-log:clear' => 'Clear all snapshots',
        'rl-elc --dry-run' => 'Preview how many rows would be deleted',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->clearEventLog((bool) $input->getOption('dry-run')));
    return self::SUCCESS;
  }

  /**
   * Clears the snapshots and returns the YAML response.
   */
  protected function clearEventLog(bool $dryRun): string {
    $this->switchToAdmin();

    $count = (int) $this->database->select('rl_arm_snapshots', 's')
      ->countQuery()
      ->execute()
      ->fetchField();

    if ($count === 0) {
      return $this->success('Event log is already empty.');
    }

    if ($dryRun) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'event-log:clear',
        'rows_to_delete' => $count,
      ]);
    }

    $this->database->truncate('rl_arm_snapshots')->execute();

    return $this->success(
      sprintf('Event log cleared (%d snapshots deleted).', $count),
      ['rows_deleted' => $count]
    );
  }

}
