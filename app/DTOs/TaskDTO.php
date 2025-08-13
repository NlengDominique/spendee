<?php

namespace App\DTOs;

class TaskDTO
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description = null,
        public readonly ?string $dueDate = null,
        public readonly string $priority = 'medium'
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            title: $data['title'],
            description: $data['description'] ?? null,
            dueDate: $data['due_date'] ?? null,
            priority: $data['priority'] ?? 'medium'
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->dueDate,
            'priority' => $this->priority,
        ];
    }
}