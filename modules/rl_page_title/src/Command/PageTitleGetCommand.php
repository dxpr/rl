<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Command;

use Drupal\rl_page_title\Entity\PageTitleExperiment;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows full details for one page title experiment.
 */
#[AsCommand(
  name: 'rl:page-title:get',
  description: '[YAML] Show full details for one page title experiment, including variants and live RL stats.',
  aliases: ['rl-ptg'],
)]
class PageTitleGetCommand extends PageTitleCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addArgument('experimentId', InputArgument::REQUIRED, 'The page title experiment entity ID')
      ->addExamples([
        'rl:page-title:get 42' => 'Show experiment 42',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $output->writeln($this->getExperiment((string) $input->getArgument('experimentId')));
    return self::SUCCESS;
  }

  /**
   * Shows full details for one page title experiment and returns the YAML response.
   */
  protected function getExperiment(string $experimentId): string {
    $this->switchToAdmin();

    $entity = $this->entityTypeManager->getStorage('rl_page_title_experiment')->load($experimentId);
    if (!$entity instanceof PageTitleExperiment) {
      return $this->error(sprintf('Page title experiment "%s" not found.', $experimentId));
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

    return $this->yaml([
      'id' => $entity->id(),
      'label' => $entity->label(),
      'path' => $entity->getPath(),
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
