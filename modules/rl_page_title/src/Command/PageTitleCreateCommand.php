<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Command;

use Drupal\Core\Language\LanguageInterface;
use Drupal\rl_page_title\Entity\PageTitleExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Creates a new page title experiment.
 */
#[AsCommand(
  name: 'rl:page-title:create',
  description: '[YAML] Create a new page title A/B test experiment.',
  aliases: ['rl-ptc'],
)]
class PageTitleCreateCommand extends PageTitleCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('path', InputArgument::REQUIRED, 'Internal path or alias to test (e.g. /node/42, /blog, /user/login)')
      ->addOption('variants', NULL, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Comma-separated alternative titles, OR multiple --variants=text flags')
      ->addOption('label', NULL, InputOption::VALUE_REQUIRED, 'Human-readable label (default: derived from path)')
      ->addOption('langcode', NULL, InputOption::VALUE_REQUIRED, 'Language code, or "und" for all languages (default: und)', LanguageInterface::LANGCODE_NOT_SPECIFIED)
      ->addOption('disabled', NULL, InputOption::VALUE_NONE, 'Create as disabled instead of active')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without creating')
      ->addExamples([
        'rl:page-title:create /blog --variants="News & Insights,Latest Articles"' => 'Create with two variants',
        'rl-ptc /node/42 --variants="Alt One" --variants="Alt Two" --langcode=es' => 'Create Spanish-only experiment',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $options = [
      'variants' => $input->getOption('variants') ?: NULL,
      'label' => $input->getOption('label'),
      'langcode' => $input->getOption('langcode'),
      'disabled' => (bool) $input->getOption('disabled'),
      'dry-run' => (bool) $input->getOption('dry-run'),
    ];
    $output->writeln($this->createExperiment((string) $input->getArgument('path'), $options));
    return self::SUCCESS;
  }

  /**
   * Creates a new page title experiment and returns the YAML response.
   */
  protected function createExperiment(string $path, array $options): string {
    $this->switchToAdmin();

    $variants = $this->parseVariants($options['variants'] ?? NULL);
    if (empty($variants)) {
      return $this->error('At least one variant is required.', ['Use --variants="Alt 1,Alt 2" or --variants=Alt1 --variants=Alt2']);
    }

    $resolved = $this->aliasManager->getPathByAlias($path);
    $internal_path = PageTitleExperiment::normalizePath($resolved);
    $langcode = (string) ($options['langcode'] ?? LanguageInterface::LANGCODE_NOT_SPECIFIED);

    // Indexed duplicate detection against the UNIQUE lookup_hash column.
    $lookup_hash = PageTitleExperiment::computeLookupHash($internal_path, $langcode);
    $duplicates = $this->entityTypeManager
      ->getStorage('rl_page_title_experiment')
      ->loadByProperties(['lookup_hash' => $lookup_hash]);
    if ($duplicates) {
      $existing = reset($duplicates);
      return $this->error(
        sprintf('An experiment for "%s" (%s) already exists: %s.', $internal_path, $langcode, $existing->id()),
        ['Use rl:page-title:update to modify it.']
      );
    }

    $label = $options['label']
      ?? $this->resolvePathLabel($internal_path)
      ?? $internal_path;

    if ($options['dry-run']) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'create',
        'experiment' => [
          'path' => $internal_path,
          'langcode' => $langcode,
          'label' => $label,
          'variants' => $variants,
          'enabled' => !$options['disabled'],
        ],
      ]);
    }

    $entity = $this->entityTypeManager->getStorage('rl_page_title_experiment')->create([
      'label' => $label,
      'path' => $internal_path,
      'langcode' => $langcode,
    ]);
    assert($entity instanceof PageTitleExperiment);
    $entity->setVariants($variants);
    if ($options['disabled']) {
      $entity->setUnpublished();
    }
    else {
      $entity->setPublished();
    }
    $entity->save();

    $this->experimentRegistry->register($entity->getRlExperimentId(), 'rl_page_title', $label);

    return $this->success(
      sprintf('Created page title experiment "%s".', $entity->id()),
      [
        'experiment' => [
          'id' => $entity->id(),
          'label' => $label,
          'path' => $internal_path,
          'langcode' => $langcode,
          'variants' => $variants,
          'rl_experiment_id' => $entity->getRlExperimentId(),
        ],
      ]
    );
  }

}
