<?php

declare(strict_types=1);

namespace Drupal\rl\Command;

use Drupal\rl\Experiment\VariantParser;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableStyle;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Base class for all RL console commands.
 *
 * The commands are plain Symfony Console commands, so they run under
 * Drupal core's `dr` CLI (Drupal 11.4+) and, through the thin subclasses in
 * src/Drush/Commands, under Drush 13. The helpers keep the YAML and
 * table/json/yaml/csv output of the former Drush commands.
 */
abstract class RlCommandBase extends Command {

  /**
   * Output formats supported for rows of fields.
   */
  protected const ROW_FORMATS = ['table', 'json', 'yaml', 'csv'];

  /**
   * Output formats supported for structured data.
   */
  protected const STRUCTURED_FORMATS = ['json', 'yaml'];

  /**
   * Adds help text built from usage examples.
   *
   * @param array<string, string> $examples
   *   Example command lines keyed to their description.
   * @param string $intro
   *   Optional introduction shown above the examples.
   */
  protected function addExamples(array $examples, string $intro = ''): static {
    $lines = $intro !== '' ? [$intro, ''] : [];
    $lines[] = 'Examples:';
    foreach ($examples as $example => $description) {
      $lines[] = '  ' . $example;
      $lines[] = '      ' . $description;
    }
    $this->setHelp(implode("\n", $lines));
    return $this;
  }

  /**
   * Adds the --format and --fields options for rows of fields.
   */
  protected function addRowFormatOptions(): static {
    $this->addOption('format', NULL, InputOption::VALUE_REQUIRED, 'Output format: ' . implode(', ', self::ROW_FORMATS), 'table');
    $this->addOption('fields', NULL, InputOption::VALUE_REQUIRED, 'Comma-separated list of fields to show (machine names or labels)');
    return $this;
  }

  /**
   * Switches to the admin user for the rest of the process.
   *
   * Does not call switchBack(), relying on process termination after
   * command execution.
   */
  protected function switchToAdmin(): void {
    // @phpstan-ignore-next-line
    if (!\Drupal::hasContainer()) {
      return;
    }

    try {
      /** @var \Drupal\Core\Session\AccountSwitcherInterface $account_switcher */
      // @phpstan-ignore-next-line
      $account_switcher = \Drupal::service('account_switcher');
      /** @var \Drupal\user\UserStorageInterface $user_storage */
      // @phpstan-ignore-next-line
      $user_storage = \Drupal::entityTypeManager()->getStorage('user');
      $admin = $user_storage->load(1);

      if ($admin) {
        $account_switcher->switchTo($admin);
      }
    }
    catch (\Exception $e) {
      // Silently fail if services aren't available yet.
    }
  }

  /**
   * Outputs data as YAML.
   */
  protected function yaml(array $data, int $inline = 4): string {
    return Yaml::dump($data, $inline, 2);
  }

  /**
   * Returns a success response as YAML.
   */
  protected function success(string $message, array $data = []): string {
    return $this->yaml(array_merge([
      'success' => TRUE,
      'message' => $message,
    ], $data));
  }

  /**
   * Returns an error response as YAML.
   */
  protected function error(string $message, array $errors = []): string {
    $data = [
      'success' => FALSE,
      'message' => $message,
    ];
    if (!empty($errors)) {
      $data['errors'] = $errors;
    }
    return $this->yaml($data);
  }

  /**
   * Returns success response with items list.
   */
  protected function successList(array $items, array $extra = []): string {
    return $this->yaml(array_merge([
      'success' => TRUE,
      'count' => count($items),
      'items' => $items,
    ], $extra));
  }

  /**
   * Writes an error message to the error output.
   *
   * @return int
   *   The failure exit code.
   */
  protected function fail(OutputInterface $output, string $message): int {
    $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
    $errorOutput->writeln(' <error>[error]</error>  ' . $message);
    return self::FAILURE;
  }

  /**
   * Renders structured data as JSON or YAML.
   *
   * @return int
   *   The exit code.
   */
  protected function renderStructured(InputInterface $input, OutputInterface $output, array $data): int {
    $format = (string) $input->getOption('format');
    if (!in_array($format, self::STRUCTURED_FORMATS, TRUE)) {
      return $this->fail($output, sprintf('Unsupported format "%s". Use: %s.', $format, implode(', ', self::STRUCTURED_FORMATS)));
    }
    $output->writeln($format === 'json'
      ? (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
      : Yaml::dump($data, PHP_INT_MAX, 2));
    return self::SUCCESS;
  }

  /**
   * Renders rows of fields as a table, JSON, YAML or CSV.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The input, with the --format and --fields options.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The output.
   * @param array<int, array<string, mixed>> $rows
   *   The rows, each keyed by field machine name.
   * @param array<string, string> $labels
   *   Field labels keyed by machine name.
   * @param string[] $defaultFields
   *   Fields shown when --fields is not given; empty for all fields.
   *
   * @return int
   *   The exit code.
   */
  protected function renderRows(InputInterface $input, OutputInterface $output, array $rows, array $labels, array $defaultFields = []): int {
    $format = (string) $input->getOption('format');
    if (!in_array($format, self::ROW_FORMATS, TRUE)) {
      return $this->fail($output, sprintf('Unsupported format "%s". Use: %s.', $format, implode(', ', self::ROW_FORMATS)));
    }

    $available = array_keys($labels);
    foreach ($rows as $row) {
      $available = array_unique(array_merge($available, array_keys($row)));
    }

    $requested = (string) ($input->getOption('fields') ?? '');
    if ($requested !== '') {
      $fields = [];
      foreach (array_map('trim', explode(',', $requested)) as $field) {
        $key = in_array($field, $available, TRUE) ? $field : array_search($field, $labels, TRUE);
        if ($key === FALSE) {
          return $this->fail($output, sprintf('Unknown field "%s". Available fields: %s.', $field, implode(', ', $available)));
        }
        $fields[] = $key;
      }
    }
    else {
      $fields = $defaultFields ?: array_values(array_filter($available, fn ($key) => $rows === [] || array_key_exists($key, $rows[0])));
    }

    $filtered = [];
    foreach ($rows as $row) {
      $item = [];
      foreach ($fields as $field) {
        if (array_key_exists($field, $row)) {
          $item[$field] = $row[$field];
        }
      }
      $filtered[] = $item;
    }
    $headers = array_map(fn ($field) => $labels[$field] ?? $field, $fields);

    switch ($format) {
      case 'json':
        $output->writeln((string) json_encode($filtered, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        break;

      case 'yaml':
        $output->writeln(Yaml::dump($filtered, PHP_INT_MAX, 2));
        break;

      case 'csv':
        $output->write($this->csvLine($headers));
        foreach ($filtered as $row) {
          $output->write($this->csvLine(array_map(fn ($field) => $this->cellValue($row[$field] ?? NULL), $fields)));
        }
        break;

      default:
        if ($filtered === []) {
          break;
        }
        $style = (new TableStyle())
          ->setHorizontalBorderChars('-')
          ->setVerticalBorderChars(' ')
          ->setDefaultCrossingChar(' ');
        $table = new Table($output);
        $table->setStyle($style);
        $table->setHeaders($headers);
        foreach ($filtered as $row) {
          $table->addRow(array_map(fn ($field) => $this->cellValue($row[$field] ?? NULL), $fields));
        }
        $table->render();
    }

    return self::SUCCESS;
  }

  /**
   * Converts a value to a table or CSV cell.
   */
  protected function cellValue(mixed $value): string {
    if (is_array($value)) {
      return implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : (string) json_encode($item), $value));
    }
    if (is_bool($value)) {
      return $value ? '1' : '';
    }
    return $value === NULL ? '' : (string) $value;
  }

  /**
   * Formats one CSV line.
   */
  protected function csvLine(array $values): string {
    $buffer = fopen('php://temp', 'r+');
    fputcsv($buffer, $values, ',', '"', '');
    rewind($buffer);
    $line = (string) stream_get_contents($buffer);
    fclose($buffer);
    return $line;
  }

  /**
   * Parses variants from the --variants option.
   *
   * A single value is split on commas; repeated --variants options are
   * taken as one variant each.
   *
   * @param mixed $raw
   *   The raw option value (string, list of strings or NULL).
   *
   * @return string[]
   *   Trimmed, non-empty variant strings.
   */
  protected function parseVariants(mixed $raw): array {
    if (is_array($raw) && count($raw) === 1) {
      $raw = reset($raw);
    }
    if ($raw === NULL || $raw === '' || $raw === []) {
      return [];
    }
    if (is_array($raw)) {
      $combined = implode("\n", $raw);
    }
    else {
      $combined = str_replace(',', "\n", (string) $raw);
    }
    return VariantParser::parse($combined);
  }

  /**
   * Gets the rl module path.
   */
  protected function getModulePath(): ?string {
    try {
      // @phpstan-ignore-next-line
      $path = \Drupal::service('extension.list.module')->getPath('rl');
      // @phpstan-ignore-next-line
      return $path ? \Drupal::root() . '/' . $path : NULL;
    }
    catch (\Exception $e) {
      return NULL;
    }
  }

  /**
   * Gets the Composer project root.
   */
  protected function getProjectRoot(): ?string {
    // @phpstan-ignore-next-line
    $dir = \Drupal::hasContainer() ? \Drupal::root() : getcwd();
    for ($i = 0; $i < 5; $i++) {
      if (file_exists($dir . '/composer.json')) {
        return $dir;
      }
      $parent = dirname($dir);
      if ($parent === $dir) {
        break;
      }
      $dir = $parent;
    }
    return NULL;
  }

}
