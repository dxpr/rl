<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Command;

use Drupal\rl_menu_link\Entity\MenuLinkExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Lists all menu link experiments.
 */
#[AsCommand(
  name: 'rl:menu-link:list',
  description: '[YAML] List all menu link experiments with their plugin IDs and language scope.',
  aliases: ['rl-mll'],
)]
class MenuLinkListCommand extends MenuLinkCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addOption('enabled', NULL, InputOption::VALUE_REQUIRED, 'Filter by enabled status: yes, no, all', 'all');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $options = [
      'enabled' => (string) $input->getOption('enabled'),
    ];
    $output->writeln($this->listExperiment($options));
    return self::SUCCESS;
  }

  /**
   * Lists all menu link experiments and returns the YAML response.
   */
  protected function listExperiment(array $options): string {
    $this->switchToAdmin();

    $storage = $this->entityTypeManager->getStorage('rl_menu_link_experiment');
    $properties = [];
    if ($options['enabled'] === 'yes') {
      $properties['enabled'] = TRUE;
    }
    elseif ($options['enabled'] === 'no') {
      $properties['enabled'] = FALSE;
    }

    $entities = $properties ? $storage->loadByProperties($properties) : $storage->loadMultiple();
    $items = [];
    foreach ($entities as $entity) {
      if (!$entity instanceof MenuLinkExperiment) {
        continue;
      }
      $rl_id = $entity->getRlExperimentId();
      $items[] = [
        'id' => $entity->id(),
        'label' => $entity->label(),
        'menu_link_plugin_id' => $entity->getMenuLinkPluginId(),
        'langcode' => $entity->language()->getId(),
        'variants' => count($entity->getVariants()) + 1,
        'enabled' => (bool) $entity->isPublished(),
        'rl_experiment_id' => $rl_id,
        'impressions' => $this->experimentManager->getTotalTurns($rl_id),
      ];
    }

    return $this->successList($items);
  }

}
