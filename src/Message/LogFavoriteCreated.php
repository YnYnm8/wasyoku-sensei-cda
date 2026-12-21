<?php

namespace App\Message;

// 注文票：お気に入りが作られたことを、あとで記録してもらうためのメモ（番号だけ）
final class LogFavoriteCreated
{
    public function __construct(
        public readonly int $userId,
        public readonly int $recipeId,      
        public readonly int $personCount,   
    ) {}
}