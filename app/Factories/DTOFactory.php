<?php

namespace App\Factories;

use App\DTOs\TaskDTO;
use App\DTOs\TaskFilterDTO;
use App\DTOs\LoginDTO;
use App\DTOs\RegisterDTO;

class DTOFactory
{
    public static function createTaskDTO(array $data): TaskDTO
    {
        return TaskDTO::fromRequest($data);
    }

    public static function createTaskFilterDTO(array $data): TaskFilterDTO
    {
        return TaskFilterDTO::fromRequest($data);
    }

    public static function createLoginDTO(array $data): LoginDTO
    {
        return LoginDTO::fromRequest($data);
    }

    public static function createRegisterDTO(array $data): RegisterDTO
    {
        return RegisterDTO::fromRequest($data);
    }
}