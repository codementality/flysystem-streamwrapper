<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem;

/**
 * Standalone PHP stream wrapper backed by a Flysystem filesystem.
 *
 * The concrete wrapper registered by FlysystemStreamWrapper::register().
 * All behaviour lives in StreamWrapperBase; this class exists so the
 * package's public wrapper is final, while the Drupal module extends the
 * abstract base instead. See DRUPAL_MODULE_ARCHITECTURE.md.
 */
final class StreamWrapper extends StreamWrapperBase
{
}
