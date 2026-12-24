<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Command;

use Drupal\rl_page_title\Entity\PageTitleExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Lists all page title experiments.
 */
#[AsCommand(
  name: 'rl:page-title:list',
  description: '[YAML] List all page title experiments with their target paths and language scope.',
  aliases: ['rl-ptl'],
)]
class PageTitleListCommand extends PageTitleCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addOption('enabled', NULL, InputOption::VALUE_REQUIRED, 'Filter by enabled status: yes, no, all', 'all')
      ->addExamples([
        'rl:page-title:list' => 'List all experiments',
        'rl-ptl --enabled=yes' => 'List only active experiments',
      ]);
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
   * Lists all page title experiments and returns the YAML response.
   */
  protected function listExperiment(array $options): string {
    $this->switchToAdmin();

    $storage = $this->entityTypeManager->getStorage('rl_page_title_experiment');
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
      if (!$entity instanceof PageTitleExperiment) {
        continue;
      }
      $rl_id = $entity->getRlExperimentId();
      $items[] = [
        'id' => $entity->id(),
        'label' => $entity->label(),
        'path' => $entity->getPath(),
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
