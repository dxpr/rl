<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Command;

use Drupal\Core\Cache\Cache;
use Drupal\rl_page_title\Entity\PageTitleExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Deletes a page title experiment and purges its analytics.
 */
#[AsCommand(
  name: 'rl:page-title:delete',
  description: '[YAML] Delete a page title experiment AND purge its RL analytics (turns, rewards, snapshots, registry).',
  aliases: ['rl-ptd'],
)]
class PageTitleDeleteCommand extends PageTitleCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The page title experiment entity ID')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview what would be deleted');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $options = [
      'dry-run' => (bool) $input->getOption('dry-run'),
    ];
    $output->writeln($this->deleteExperiment((string) $input->getArgument('experimentId'), $options));
    return self::SUCCESS;
  }

  /**
   * Deletes a page title experiment and purges its analytics and returns the YAML response.
   */
  protected function deleteExperiment(string $experimentId, array $options): string {
    $this->switchToAdmin();

    $entity = $this->entityTypeManager->getStorage('rl_page_title_experiment')->load($experimentId);
    if (!$entity instanceof PageTitleExperiment) {
      return $this->error(sprintf('Page title experiment "%s" not found.', $experimentId));
    }

    $rl_id = $entity->getRlExperimentId();
    $turns = $this->experimentManager->getTotalTurns($rl_id);

    if ($options['dry-run']) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'delete',
        'experiment' => [
          'id' => $entity->id(),
          'path' => $entity->getPath(),
          'langcode' => $entity->language()->getId(),
          'rl_experiment_id' => $rl_id,
          'analytics_turns' => $turns,
        ],
      ]);
    }

    // Capture the path before delete so we can invalidate the render-cache
    // tag afterward; mirrors the GUI delete form.
    $path = $entity->getPath();

    // Purge analytics first; if it fails, the entity is left intact for retry.
    $this->experimentManager->purgeExperiment($rl_id);
    $entity->delete();

    // Close the cache-as-you-invalidate loop: cached pages at this path
    // still carry `rl_page_title:{path}` and would keep serving the now-
    // deleted experiment's rendered variant until natural cache turnover.
    Cache::invalidateTags(['rl_page_title:' . $path]);

    return $this->success(
      sprintf('Deleted page title experiment "%s" and purged %d turns.', $experimentId, $turns),
    );
  }

}
