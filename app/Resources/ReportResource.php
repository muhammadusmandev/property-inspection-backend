<?php

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Resources\{ InspectionAreaResource, ReportContactResource };

class ReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'user_id' => $this->user_id,
            'property_id' => $this->property_id,
            'template_id' => $this->template_id,
            'status' => $this->status,
            'type' => $this->type,
            'report_date' => $this->report_date,
            'locked_at' => $this->locked_at,
            'occupancy_status' =>  $this->occupancy_status,
            'access_instructions' =>  $this->access_instructions,
            'key_location' =>  $this->key_location,
            'key_return_instructions' =>  $this->key_return_instructions,
            'scheduled_date' =>  $this->scheduled_date,
            'scheduled_time' =>  $this->scheduled_time,
            'special_instructions' => $this->special_instructions,
            'download_link' => $this->pdf_path ? route('reports.download', ['file' => basename($this->pdf_path)]) : null,
            'pdf_path' => $this->pdf_path,
            'signed_pdf_path' => $this->signed_pdf_path,
            'download_signed_pdf_link' => $this->signed_pdf_path ? route('reports.download', ['file' => basename($this->signed_pdf_path)]) : null,
            'signed_pdf_generated_at' => $this->signed_pdf_generated_at,
            'signature_status' => $this->signature_status,
            'uuid' => $this->uuid,
            'workflow_step' => $this->workflow_step,
            'delivery_status' => $this->delivery_status,
            'generated_at' => $this->generated_at,
            'sent_at' => $this->sent_at,
            'completed_at' => $this->completed_at,
            'cancelled_at' => $this->cancelled_at,
            'notes' => $this->notes,
            'property' => $this->property,
            'template' => $this->template,
            'areas' => ReportAreaResource::collection($this->whenLoaded('areas')) ?? [],
            'checklist' => $this->checklistItemsWithStatus(),
            'contacts' => ReportContactResource::collection($this->contacts),
        ];
    }
}
