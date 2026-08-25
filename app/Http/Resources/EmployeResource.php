<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "table" => $this->table,
            "transport_lists" => $this->transport_lists->pluck('transport_list_id')->all(),
            "razryad" => $this->razryad,
            "job_start_at" => $this->job_start_at,
        ];
    }
}
