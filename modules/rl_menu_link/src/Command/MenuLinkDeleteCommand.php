<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Command;

use Drupal\Core\Cache\Cache;
use Drupal\rl_menu_link\Entity\MenuLinkExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Deletes a menu link experiment and purges its analytics.
 */
#[AsCommand(
  name: 'rl:menu-link:delete',
  description: '[YAML] Delete a menu link experiment AND purge its RL analytics.',
  aliases: ['rl-mld'],
)]
class MenuLinkDeleteCommand extends MenuLinkCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The menu link experiment entity ID')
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
   * Deletes a menu link experiment and purges its analytics and returns the YAML response.
   */
  protected function deleteExperiment(string $experimentId, array $options): string {
    $this->switchToAdmin();

    $entity = $this->entityTypeManager->getStorage('rl_menu_link_experiment')->load($experimentId);
    if (!$entity instanceof MenuLinkExperiment) {
      return $this->error(sprintf('Menu link experiment "%s" not found.', $experimentId));
    }

    $rl_id = $entity->getRlExperimentId();
    $turns = $this->experimentManager->getTotalTurns($rl_id);

    if ($options['dry-run']) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'delete',
        'experiment' => [
          'id' => $entity->id(),
          'menu_link_plugin_id' => $entity->getMenuLinkPluginId(),
          'langcode' => $entity->language()->getId(),
          'rl_experiment_id' => $rl_id,
          'analytics_turns' => $turns,
        ],
      ]);
    }

    // Capture the plugin ID before delete so we can invalidate the
    // render-cache tags afterward; mirrors the GUI delete form.
    $plugin_id = $entity->getMenuLinkPluginId();

    $this->experimentManager->purgeExperiment($rl_id);
    $entity->delete();

    // Close the cache-as-you-invalidate loop: cached menus still carry
    // `rl_menu_link:{plugin_id}` and `rl_menu_link:all` and would keep
    // serving the now-deleted experiment's rendered variant label until
    // natural cache turnover.
    Cache::invalidateTags([
      'rl_menu_link:all',
      'rl_menu_link:' . $plugin_id,
    ]);

    return $this->success(
      sprintf('Deleted menu link experiment "%s" and purged %d turns.', $experimentId, $turns),
    );
  }

}
