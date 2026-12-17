<?php

namespace App\Event;

use App\Entity\Recipe;
use App\Entity\User;

/**
 * Publié quand un favori vient d'être créé.
 */
final class FavoriteCreatedEvent
{
    public function __construct(
        public readonly User $user,       
        public readonly Recipe $recipe,     
        public readonly int $personCount     
    ) {}
}