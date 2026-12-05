<?php

namespace App\Services\Firebase;

use RuntimeException;

/**
 * Firestore could not be reached or refused a read/write.
 */
class FirestoreException extends RuntimeException {}
