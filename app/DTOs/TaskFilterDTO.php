<?php

namespace App\DTOs;

class TaskFilterDTO
{
    public function __construct(
        public readonly ?string $status = null,
        public readonly ?string $priority = null,
        public readonly ?string $dueDateFrom = null,
        public readonly ?string $dueDateTo = null,
        public readonly string $sortBy = 'created_at',
        public readonly string $sortOrder = 'desc',
        public readonly int $page = 1,
        public readonly int $perPage = 15
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            status: $data['status'] ?? null,
            priority: $data['priority'] ?? null,
            dueDateFrom: $data['due_date_from'] ?? null,
            dueDateTo: $data['due_date_to'] ?? null,
            sortBy: $data['sort_by'] ?? 'created_at',
            sortOrder: $data['sort_order'] ?? 'desc',
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 15)
        );
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'priority' => $this->priority,
            'due_date_from' => $this->dueDateFrom,
            'due_date_to' => $this->dueDateTo,
            'sort_by' => $this->sortBy,
            'sort_order' => $this->sortOrder,
        ];
    }

    public function getCacheKey(): string
    {
        return md5(serialize($this->toArray()) . "_page_{$this->page}_per_{$this->perPage}");
    }
}