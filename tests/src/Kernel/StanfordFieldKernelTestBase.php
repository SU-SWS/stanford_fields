<?php

namespace Drupal\Tests\stanford_fields\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;

/**
 * Base class for stanford_fields kernel tests.
 */
abstract class StanfordFieldKernelTestBase extends KernelTestBase {

  /**
   * {@inheritDoc}
   */
  protected static $modules = [
    'system',
    'path_alias',
    'node',
    'user',
    'datetime',
    'datetime_range',
    'stanford_fields',
    'field',
    'field_ui',
    'link',
    'taxonomy',
    'text',
    'cshs',
    'filter',
  ];

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('field_config');
    $this->installEntitySchema('date_format');
    $this->installEntitySchema('taxonomy_term');
    $this->installEntitySchema('path_alias');
    $this->installConfig(['system', 'field', 'link']);
    $this->installSchema('node', ['node_access']);

    NodeType::create(['type' => 'page'])->save();
    Role::create(['id' => RoleInterface::ANONYMOUS_ID])->save();
    Role::create(['id' => RoleInterface::AUTHENTICATED_ID])->save();
    Role::load(RoleInterface::ANONYMOUS_ID)
      ->grantPermission('access content')
      ->save();
    Role::load(RoleInterface::AUTHENTICATED_ID)
      ->grantPermission('access content')
      ->save();
  }

}
