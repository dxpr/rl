<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Command;

use Drupal\rl_page_title\Entity\PageTitleExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Updates an existing page title experiment.
 */
#[AsCommand(
  name: 'rl:page-title:update',
  description: '[YAML] Update an existing page title experiment.',
  aliases: ['rl-ptu'],
)]
class PageTitleUpdateCommand extends PageTitleCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The page title experiment entity ID')
      ->addOption('label', NULL, InputOption::VALUE_REQUIRED, 'New human-readable label')
      ->addOption('variants', NULL, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Replace variants list (comma-separated, or multiple --variants flags)')
      ->addOption('enable', NULL, InputOption::VALUE_NONE, 'Set enabled state to true')
      ->addOption('disable', NULL, InputOption::VALUE_NONE, 'Set enabled state to false')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without saving');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $options = [
      'label' => $input->getOption('label'),
      'variants' => $input->getOption('variants') ?: NULL,
      'enable' => (bool) $input->getOption('enable'),
      'disable' => (bool) $input->getOption('disable'),
      'dry-run' => (bool) $input->getOption('dry-run'),
    ];
    $output->writeln($this->updateExperiment((string) $input->getArgument('experimentId'), $options));
    return self::SUCCESS;
  }

  /**
   * Updates an existing page title experiment and returns the YAML response.
   */
  protected function updateExperiment(string $experimentId, array $options): string {
    $this->switchToAdmin();

    $entity = $this->entityTypeManager->getStorage('rl_page_title_experiment')->load($experimentId);
    if (!$entity instanceof PageTitleExperiment) {
      return $this->error(sprintf('Page title experiment "%s" not found.', $experimentId));
    }

    $changes = [];
    if ($options['label'] !== NULL) {
      $changes['label'] = $options['label'];
    }
    if ($options['variants'] !== NULL) {
      $variants = $this->parseVariants($options['variants']);
      if (empty($variants)) {
        return $this->error('At least one variant is required when --variants is provided.');
      }
      $changes['variants'] = $variants;
    }
    if ($options['enable']) {
      $changes['enabled'] = TRUE;
    }
    elseif ($options['disable']) {
      $changes['enabled'] = FALSE;
    }

    if (empty($changes)) {
      return $this->error('Nothing to update. Provide --label, --variants, --enable, or --disable.');
    }

    if ($options['dry-run']) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'update',
        'experiment_id' => $experimentId,
        'changes' => $changes,
      ]);
    }

    if (isset($changes['label'])) {
      $entity->set('label', $changes['label']);
    }
    if (isset($changes['variants'])) {
      $entity->setVariants($changes['variants']);
    }
    if (array_key_exists('enabled', $changes)) {
      if ($changes['enabled']) {
        $entity->setPublished();
      }
      else {
        $entity->setUnpublished();
      }
    }
    $entity->save();

    $this->experimentRegistry->register($entity->getRlExperimentId(), 'rl_page_title', $entity->label());

    return $this->success(
      sprintf('Updated page title experiment "%s".', $experimentId),
      ['changes' => $changes]
    );
  }

}
