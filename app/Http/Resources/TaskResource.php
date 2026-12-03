<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'title' => $this->title,
            'subject' => $this->subject,
            'dueDate' => $this->due_date->format('Y-m-d'),
            'completed' => $this->completed,
        ];
    }
}
