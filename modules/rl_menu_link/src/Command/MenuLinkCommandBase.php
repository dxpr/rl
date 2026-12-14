<?php

declare(strict_types=1);

namespace Drupal\rl_menu_link\Command;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Menu\MenuLinkManagerInterface;
use Drupal\rl\Registry\ExperimentRegistryInterface;
use Drupal\rl\Service\ExperimentManagerInterface;
use Drupal\rl\Command\RlCommandBase;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the menu link A/B test experiment commands.
 */
abstract class MenuLinkCommandBase extends RlCommandBase {

  /**
   * Constructs the command.
   */
  public function __construct(
    #[Autowire(service: 'entity_type.manager')]
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'rl.experiment_registry')]
    protected readonly ExperimentRegistryInterface $experimentRegistry,
    #[Autowire(service: 'rl.experiment_manager')]
    protected readonly ExperimentManagerInterface $experimentManager,
    #[Autowire(service: 'plugin.manager.menu.link')]
    protected readonly MenuLinkManagerInterface $menuLinkManager,
  ) {
    parent::__construct();
  }

  /**
   * Resolve a sensible default label for the given menu link plugin ID.
   *
   * Mirrors what the entity edit form's vertical tab does: ask the menu
   * link manager for the link's current title (e.g. "Blog" for a
   * menu_link_content link, "Content" for system.admin_content) so the
   * auto-generated experiment label reflects what users actually see in
   * the navigation rather than the raw plugin ID.
   *
   * Returns NULL if the plugin can't be instantiated; callers should fall
   * back to the plugin ID itself.
   */
  protected function resolvePluginLabel(string $plugin_id): ?string {
    if (!$this->menuLinkManager->hasDefinition($plugin_id)) {
      return NULL;
    }
    try {
      $title = (string) $this->menuLinkManager->createInstance($plugin_id)->getTitle();
      return $title !== '' ? $title : NULL;
    }
    catch (\Exception $e) {
      return NULL;
    }
  }

}
