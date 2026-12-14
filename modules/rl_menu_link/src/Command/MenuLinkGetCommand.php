<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Command;

use Drupal\rl_menu_link\Entity\MenuLinkExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows full details for one menu link experiment.
 */
#[AsCommand(
  name: 'rl:menu-link:get',
  description: '[YAML] Show full details for one menu link experiment, including variants and live RL stats.',
  aliases: ['rl-mlg'],
)]
class MenuLinkGetCommand extends MenuLinkCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The menu link experiment entity ID');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->getExperiment((string) $input->getArgument('experimentId')));
    return self::SUCCESS;
  }

  /**
   * Shows full details for one menu link experiment and returns the YAML response.
   */
  protected function getExperiment(string $experimentId): string {
    $this->switchToAdmin();

    $entity = $this->entityTypeManager->getStorage('rl_menu_link_experiment')->load($experimentId);
    if (!$entity instanceof MenuLinkExperiment) {
      return $this->error(sprintf('Menu link experiment "%s" not found.', $experimentId));
    }

    $rl_id = $entity->getRlExperimentId();
    $arms = [];
    foreach ($this->experimentManager->getAllArmsData($rl_id) as $arm) {
      $arms[$arm->arm_id] = [
        'turns' => (int) $arm->turns,
        'rewards' => (int) $arm->rewards,
        'rate' => $arm->turns > 0 ? round(($arm->rewards / $arm->turns) * 100, 2) : 0.0,
      ];
    }

    $original_label = NULL;
    if ($this->menuLinkManager->hasDefinition($entity->getMenuLinkPluginId())) {
      try {
        $original_label = (string) $this->menuLinkManager
          ->createInstance($entity->getMenuLinkPluginId())
          ->getTitle();
      }
      catch (\Exception $e) {
        // Ignore.
      }
    }

    return $this->yaml([
      'id' => $entity->id(),
      'label' => $entity->label(),
      'menu_link_plugin_id' => $entity->getMenuLinkPluginId(),
      'original_label' => $original_label,
      'langcode' => $entity->language()->getId(),
      'enabled' => (bool) $entity->isPublished(),
      'variants' => $entity->getVariants(),
      'rl_experiment_id' => $rl_id,
      'analytics' => [
        'total_turns' => $this->experimentManager->getTotalTurns($rl_id),
        'arms' => $arms,
      ],
    ]);
  }

}
