<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Command;

use Drupal\Core\Language\LanguageInterface;
use Drupal\rl_menu_link\Entity\MenuLinkExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Creates a new menu link experiment.
 */
#[AsCommand(
  name: 'rl:menu-link:create',
  description: '[YAML] Create a new menu link A/B test experiment.',
  aliases: ['rl-mlc'],
)]
class MenuLinkCreateCommand extends MenuLinkCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('pluginId', InputArgument::REQUIRED, 'Menu link plugin ID (e.g. menu_link_content:abc-uuid or system.admin_content)')
      ->addOption('variants', NULL, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Comma-separated alternative labels, OR multiple --variants flags')
      ->addOption('label', NULL, InputOption::VALUE_REQUIRED, 'Human-readable experiment label (default: derived from plugin ID)')
      ->addOption('langcode', NULL, InputOption::VALUE_REQUIRED, 'Language code, or "und" for all languages (default: und)', LanguageInterface::LANGCODE_NOT_SPECIFIED)
      ->addOption('disabled', NULL, InputOption::VALUE_NONE, 'Create as disabled')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without creating')
      ->addExamples([
        'rl:menu-link:create system.admin_content --variants="Content,Manage Content"' => 'Test core admin link',
        'rl-mlc menu_link_content:abc-uuid --variants="Services,What We Do" --langcode=en' => 'English-only experiment',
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
    $output->writeln($this->createExperiment((string) $input->getArgument('pluginId'), $options));
    return self::SUCCESS;
  }

  /**
   * Creates a new menu link experiment and returns the YAML response.
   */
  protected function createExperiment(string $pluginId, array $options): string {
    $this->switchToAdmin();

    $variants = $this->parseVariants($options['variants'] ?? NULL);
    if (empty($variants)) {
      return $this->error('At least one variant is required.', ['Use --variants="Alt 1,Alt 2" or --variants=Alt1 --variants=Alt2']);
    }

    $pluginId = trim($pluginId, " \n\r\t\v\0");
    if (!$this->menuLinkManager->hasDefinition($pluginId)) {
      return $this->error(sprintf('No menu link plugin "%s" is registered.', $pluginId));
    }

    $langcode = (string) ($options['langcode'] ?? LanguageInterface::LANGCODE_NOT_SPECIFIED);

    // Indexed duplicate detection against the UNIQUE lookup_hash column.
    $lookup_hash = MenuLinkExperiment::computeLookupHash($pluginId, $langcode);
    $duplicates = $this->entityTypeManager
      ->getStorage('rl_menu_link_experiment')
      ->loadByProperties(['lookup_hash' => $lookup_hash]);
    if ($duplicates) {
      $existing = reset($duplicates);
      return $this->error(
        sprintf('An experiment for "%s" (%s) already exists: %s.', $pluginId, $langcode, $existing->id()),
        ['Use rl:menu-link:update to modify it.']
      );
    }

    $label = $options['label'] ?? $this->resolvePluginLabel($pluginId) ?? $pluginId;

    if ($options['dry-run']) {
      return $this->yaml([
        'dry_run' => TRUE,
        'action' => 'create',
        'experiment' => [
          'menu_link_plugin_id' => $pluginId,
          'langcode' => $langcode,
          'label' => $label,
          'variants' => $variants,
          'enabled' => !$options['disabled'],
        ],
      ]);
    }

    $entity = $this->entityTypeManager->getStorage('rl_menu_link_experiment')->create([
      'label' => $label,
      'menu_link_plugin_id' => $pluginId,
      'langcode' => $langcode,
    ]);
    assert($entity instanceof MenuLinkExperiment);
    $entity->setVariants($variants);
    if ($options['disabled']) {
      $entity->setUnpublished();
    }
    else {
      $entity->setPublished();
    }
    $entity->save();

    $this->experimentRegistry->register($entity->getRlExperimentId(), 'rl_menu_link', $label);

    return $this->success(
      sprintf('Created menu link experiment "%s".', $entity->id()),
      [
        'experiment' => [
          'id' => $entity->id(),
          'label' => $label,
          'menu_link_plugin_id' => $pluginId,
          'langcode' => $langcode,
          'variants' => $variants,
          'rl_experiment_id' => $entity->getRlExperimentId(),
        ],
      ]
    );
  }

}
