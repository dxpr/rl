<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Drupal\Core\Database\Connection;
use Drupal\rl\Registry\ExperimentRegistryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the RL experiment lifecycle commands.
 */
abstract class RlExperimentCommandBase extends RlCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'rl.experiment_registry')]
    protected readonly ExperimentRegistryInterface $experimentRegistry,
    #[Autowire(service: 'database')]
    protected readonly Connection $database,
  ) {
    parent::__construct();
  }

}
