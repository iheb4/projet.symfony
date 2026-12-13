<?php

namespace App\Service;

/** Levée quand une action viole une règle de gestion ; le message est affiché à l'utilisateur. */
final class RegleMetierException extends \DomainException
{
}
