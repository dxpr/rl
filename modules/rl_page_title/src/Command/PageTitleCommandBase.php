<?php

declare(strict_types=1);

namespace Drupal\rl_page_title\Command;

use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\path_alias\AliasManagerInterface;
use Drupal\rl\Registry\ExperimentRegistryInterface;
use Drupal\rl\Service\ExperimentManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Drupal\rl\Command\RlCommandBase;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the page title A/B test experiment commands.
 */
abstract class PageTitleCommandBase extends RlCommandBase {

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
    #[Autowire(service: 'path_alias.manager')]
    protected readonly AliasManagerInterface $aliasManager,
    #[Autowire(service: 'router.no_access_checks')]
    protected readonly RouterInterface $router,
    #[Autowire(service: 'title_resolver')]
    protected readonly TitleResolverInterface $titleResolver,
  ) {
    parent::__construct();
  }

  /**
   * Resolve a sensible default label for the given internal path.
   *
   * Mirrors what the entity edit form's vertical tab does: prefer the
   * matched entity's label (e.g. node title for /node/12), and fall back
   * to the route's resolved title (e.g. "Administration" for /admin) so
   * that auto-generated experiment labels reflect what users actually
   * see in the page title rather than the raw URL.
   *
   * Returns NULL if neither resolution succeeds; callers should fall
   * back to the path itself.
   */
  protected function resolvePathLabel(string $internal_path): ?string {
    try {
      $match = $this->router->match($internal_path);
    }
    catch (\Exception $e) {
      return NULL;
    }

    // Prefer entity label when the route binds a content entity parameter.
    foreach ($match as $value) {
      if ($value instanceof ContentEntityInterface) {
        $label = $value->label();
        if ($label !== NULL && $label !== '') {
          return (string) $label;
        }
      }
    }

    // Otherwise resolve the route's title (covers /admin, /user/login, etc.).
    try {
      $route = $match['_route_object'] ?? NULL;
      if ($route === NULL) {
        return NULL;
      }
      $request = Request::create($internal_path);
      $title = $this->titleResolver->getTitle($request, $route);
      if ($title === NULL || $title === '') {
        return NULL;
      }
      return (string) $title;
    }
    catch (\Exception $e) {
      return NULL;
    }
  }

}
