<?php

namespace Drupal\Tests\stanford_fields\Kernel\Service;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\Node;
use Drupal\Tests\stanford_fields\Kernel\StanfordFieldKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the field cache service.
 */
#[Group('stanford_fields')]
#[RunTestsInSeparateProcesses]
class FieldCacheTest extends StanfordFieldKernelTestBase {

  /**
   * Array of cache tags scheduled for invalidation.
   *
   * @var array
   */
  protected $invalidatedTags = [];

  /**
   * Date field format to save the date as.
   *
   * @var string
   */
  protected $dateFieldFormat = DateTimeItemInterface::DATE_STORAGE_FORMAT;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Create a comment field attached to a host 'entity_test' entity.
    FieldStorageConfig::create([
      'entity_type' => 'node',
      'type' => 'datetime',
      'field_name' => 'field_date',
    ])->save();
    FieldConfig::create([
      'entity_type' => 'node',
      'bundle' => 'page',
      'field_name' => 'field_date',
    ])->save();
    FieldStorageConfig::create([
      'entity_type' => 'node',
      'type' => 'daterange',
      'field_name' => 'field_daterange',
    ])->save();
    FieldConfig::create([
      'entity_type' => 'node',
      'bundle' => 'page',
      'field_name' => 'field_daterange',
    ])->save();

    $cache_invalidator = $this->createMock(CacheTagsInvalidatorInterface::class);
    $cache_invalidator->method('invalidateTags')
      ->willReturnCallback([$this, 'invalidateTagsCallback']);
    \Drupal::getContainer()->set('cache_tags.invalidator', $cache_invalidator);
  }

  /**
   * Test that the field value will trigger an invalidation.
   */
  public function testDateInvalidation() {
    \Drupal::service('stanford_fields.field_cache')
      ->invalidateDateFieldsCache();
    $this->assertEmpty($this->invalidatedTags);

    $node = Node::create([
      'type' => 'page',
      'title' => 'foo',
      'field_date' => date($this->dateFieldFormat, time() + 60 * 60 * 24 * 3),
    ]);
    $node->save();

    $this->invalidatedTags = [];
    \Drupal::service('stanford_fields.field_cache')
      ->invalidateDateFieldsCache();
    $this->assertEmpty($this->invalidatedTags);

    \Drupal::state()
      ->set('stanford_fields.dates_cleared', time() - 60 * 60 * 24 * 4);
    $node->set('field_date', date($this->dateFieldFormat, time() - 60 * 60 * 24 * 3))
      ->save();
    $this->invalidatedTags = [];
    \Drupal::service('stanford_fields.field_cache')
      ->invalidateDateFieldsCache();
    $this->assertTrue(in_array('node:' . $node->id(), $this->invalidatedTags));

    \Drupal::state()
      ->set('stanford_fields.dates_cleared', time() - 60 * 60 * 24 * 4);
    $daterange = [
      'value' => date($this->dateFieldFormat, time() - 60 * 60 * 24 * 10),
      'end_value' => date($this->dateFieldFormat, time() - 60 * 60 * 24),
    ];
    $node->set('field_date', [])
      ->set('field_daterange', $daterange)
      ->save();

    $this->invalidatedTags = [];
    \Drupal::service('stanford_fields.field_cache')
      ->invalidateDateFieldsCache();
    $this->assertTrue(in_array('node:' . $node->id(), $this->invalidatedTags));
  }

  /**
   * Run the same tests as above, but with a date time storage.
   */
  public function testDateTimeInvalidation() {
    $this->dateFieldFormat = DateTimeItemInterface::DATETIME_STORAGE_FORMAT;
    FieldStorageConfig::load('node.field_date')
      ->setSetting('datetime_type', 'datetime')
      ->save();
    $this->testDateInvalidation();
  }

  /**
   * Date and time values are stored in UTC, whatever the site's timezone.
   */
  public function testDateTimeInvalidationUsesStorageTimezone() {
    // Kernel tests run in Australia/Sydney, ahead of UTC, so comparing in the
    // site's timezone would treat future values as passed and recent ones as
    // not yet passed.
    $this->assertNotEquals('UTC', date_default_timezone_get());

    FieldStorageConfig::load('node.field_date')
      ->setSetting('datetime_type', 'datetime')
      ->save();
    $storage_format = DateTimeItemInterface::DATETIME_STORAGE_FORMAT;

    $past = Node::create([
      'type' => 'page',
      'title' => 'An hour ago',
      'field_date' => gmdate($storage_format, time() - 60 * 60),
    ]);
    $past->save();
    $future = Node::create([
      'type' => 'page',
      'title' => 'In an hour',
      'field_date' => gmdate($storage_format, time() + 60 * 60),
    ]);
    $future->save();

    \Drupal::state()
      ->set('stanford_fields.dates_cleared', time() - 2 * 60 * 60);
    $this->invalidatedTags = [];
    \Drupal::service('stanford_fields.field_cache')
      ->invalidateDateFieldsCache();
    $this->assertContains('node:' . $past->id(), $this->invalidatedTags);
    $this->assertNotContains('node:' . $future->id(), $this->invalidatedTags);
  }

  /**
   * Cache invalidation callback.
   */
  public function invalidateTagsCallback($tags) {
    $this->invalidatedTags = $tags;
  }

}
