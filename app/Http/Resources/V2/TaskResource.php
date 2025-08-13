<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->due_date?->format('Y-m-d'),
            'priority' => $this->priority,
            'status' => $this->status,
            'completed_at' => $this->completed_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            
            // V2 Enhanced fields
            'priority_score' => $this->calculatePriorityScore(),
            'days_until_due' => $this->due_date ? now()->diffInDays($this->due_date, false) : null,
            'is_overdue' => $this->due_date && $this->due_date->isPast() && $this->status !== 'completed',
            'completion_percentage' => $this->status === 'completed' ? 100 : 0,
            'estimated_effort' => $this->getEstimatedEffort(),
            'tags' => $this->getTags(),
            'metadata' => [
                'created_via' => 'api_v2',
                'last_modified_by' => $this->user->name,
                'version' => 2,
            ],
        ];
    }

    private function calculatePriorityScore(): int
    {
        $baseScore = match ($this->priority) {
            'high' => 100,
            'medium' => 50,
            'low' => 25,
            default => 50,
        };

        // Adjust score based on due date proximity
        if ($this->due_date) {
            $daysUntilDue = now()->diffInDays($this->due_date, false);
            if ($daysUntilDue < 0) {
                $baseScore += 50; // Overdue bonus
            } elseif ($daysUntilDue <= 3) {
                $baseScore += 25; // Due soon bonus
            }
        }

        return $baseScore;
    }

    private function getEstimatedEffort(): string
    {
        // Simple estimation based on title length and priority
        $titleLength = strlen($this->title);
        $descriptionLength = strlen($this->description ?? '');
        
        $baseEffort = match ($this->priority) {
            'high' => 4,
            'medium' => 2,
            'low' => 1,
            default => 2,
        };

        if ($titleLength > 50 || $descriptionLength > 200) {
            $baseEffort += 2;
        }

        return match (true) {
            $baseEffort <= 2 => 'Small',
            $baseEffort <= 4 => 'Medium',
            $baseEffort <= 6 => 'Large',
            default => 'Extra Large',
        };
    }

    private function getTags(): array
    {
        $tags = [];

        if ($this->priority === 'high') {
            $tags[] = 'urgent';
        }

        if ($this->due_date && $this->due_date->isToday()) {
            $tags[] = 'due-today';
        }

        if ($this->due_date && $this->due_date->isPast() && $this->status !== 'completed') {
            $tags[] = 'overdue';
        }

        if ($this->status === 'completed') {
            $tags[] = 'completed';
        }

        return $tags;
    }
}