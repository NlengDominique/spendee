<?php

namespace App\CQRS\Queries;

use App\Models\User;

class GetUserStatsQuery
{
    public function __construct(
        public readonly User $user
    ) {}
}