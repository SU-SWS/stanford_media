<?php

namespace Drupal\Tests\stanford_media\Kernel;

use Drupal\Core\File\FileExists;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\MediaType;

/**
 * Base class for Stanford Media kernel tests.
 */
abstract class StanfordMediaTestBase extends KernelTestBase {

  /**
   * {@inheritDoc}
   */
  protected static $modules = [
    'system',
    'stanford_media',
    'field',
    'file',
    'image',
    'dropzonejs',
    'user',
    'media',
    'media_library',
    'views',
    'filter',
    'path_alias',
  ];

  /**
   * The media type used in the tests.
   *
   * @var \Drupal\media\MediaTypeInterface
   */
  protected $mediaType;

  /**
   * This test's own temporary directory.
   *
   * @var string
   */
  protected $tempDirectory;

  /**
   * {@inheritDoc}
   */
  protected function setUpFilesystem() {
    parent::setUpFilesystem();
    // Give each test its own temporary:// directory. The tests copy, upload and
    // delete temporary://testfile.txt, so tests running in parallel would
    // otherwise share and remove each other's file. It has to be a real
    // directory, not vfs, because dropzonejs calls stat() on the uploads.
    $this->tempDirectory = sys_get_temp_dir() . '/stanford_media_' . $this->databasePrefix;
    if (!is_dir($this->tempDirectory)) {
      mkdir($this->tempDirectory, 0775, TRUE);
    }
    $this->setSetting('file_temp_path', $this->tempDirectory);
  }

  /**
   * {@inheritDoc}
   */
  protected function tearDown(): void {
    if ($this->tempDirectory && is_dir($this->tempDirectory)) {
      \Drupal::service('file_system')->deleteRecursive($this->tempDirectory);
    }
    parent::tearDown();
  }

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('file');
    $this->installEntitySchema('user');
    $this->installEntitySchema('media');
    $this->installEntitySchema('path_alias');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig('system');
    $this->installConfig('media');

    $this->mediaType = MediaType::create([
      'name' => 'file',
      'id' => 'file',
      'source' => 'file',
    ]);
    $this->mediaType->save();
    // Create the source field.
    $source_field = $this->mediaType->getSource()
      ->createSourceField($this->mediaType);
    $source_field->getFieldStorageDefinition()->save();
    $source_field->save();
    $this->mediaType->set('source_configuration', ['source_field' => $source_field->getName()])
      ->save();

    \Drupal::service('file_system')
      ->copy(__DIR__ . '/testfile.txt', 'temporary://testfile.txt', FileExists::Replace);
  }

}
