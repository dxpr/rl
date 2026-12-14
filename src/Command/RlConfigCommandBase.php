<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the RL configuration commands.
 */
abstract class RlConfigCommandBase extends RlCommandBase {

  /**
   * Valid settings with their types, defaults, and constraints.
   */
  protected const SETTINGS_SCHEMA = [
    'debug_mode' => [
      'type' => 'boolean',
      'default' => FALSE,
      'description' => 'Enable Thompson Sampling score logging for debugging.',
    ],
    'enable_event_log' => [
      'type' => 'boolean',
      'default' => TRUE,
      'description' => 'Record snapshots over time for historical visualization.',
    ],
    'event_log_max_rows' => [
      'type' => 'integer',
      'default' => 100000,
      'min' => 1000,
      'max' => 10000000,
      'description' => 'Maximum rows in rl_arm_snapshots before cron cleanup.',
    ],
    'chart_line_threshold' => [
      'type' => 'integer',
      'default' => 9,
      'min' => 2,
      'max' => 50,
      'description' => 'Max variants for 2D line chart; above this uses 3D landscape.',
    ],
  ];

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'config.factory')]
    protected readonly ConfigFactoryInterface $configFactory,
    #[Autowire(service: 'database')]
    protected readonly Connection $database,
  ) {
    parent::__construct();
  }

  /**
   * Returns the error response for an unknown setting key.
   */
  protected function unknownSetting(string $key): string {
    return $this->error(
      sprintf('Unknown setting "%s".', $key),
      ['Valid keys: ' . implode(', ', array_keys(self::SETTINGS_SCHEMA))]
    );
  }

  /**
   * Normalizes a string value to the correct type.
   */
  protected function normalizeValue(string $value, array $schema): mixed {
    return match ($schema['type']) {
      'boolean' => match (TRUE) {
        in_array(strtolower($value), ['1', 'true', 'yes', 'on']) => TRUE,
        in_array(strtolower($value), ['0', 'false', 'no', 'off']) => FALSE,
        default => NULL,
      },
      'integer' => is_numeric($value) ? (int) $value : NULL,
      default => $value,
    };
  }

}
