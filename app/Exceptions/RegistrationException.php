<?php

namespace App\Exceptions;

use Exception;

/** Levée dans la transaction d'inscription (complet, fermé) : annule la transaction. */
class RegistrationException extends Exception {}
