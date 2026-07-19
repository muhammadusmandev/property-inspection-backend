<?php

namespace App\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $logo = $this->media()
            ->where('file_path', 'like', 'company_logos/%')
            ->first();

        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'email'        => $this->email,
            'phone_number' => $this->phone_number,
            'gender'       => $this->gender,
            'inspector_id'   => $this->inspector_id,
            'inspector_name' => $this->inspector?->name,
            // Company details
            'company' => $this->company,
            'website' => $this->website,
            'incorporation_no' => $this->incorporation_no,
            'logo' => $logo?->file_path,
            'logo_url' => $logo ? Storage::disk('public')->url($logo->file_path) : null,
            'address' => $this->address,
            'address_2' => $this->address_2,
            'city' => $this->city,
            'state' => $this->state,
            'postal_code' => $this->postal_code,
            'country' => $this->country,
            'created_at'   => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
