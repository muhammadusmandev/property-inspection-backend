<?php

namespace App\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ReportContactResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id'             => $this->id,
            'uuid'           => $this->uuid,
            'report_id'      => $this->report_id,
            'name'           => $this->name,
            'email'          => $this->email,
            'phone'          => $this->phone,
            'contact_type'   => $this->contact_type,
            'can_sign'       => $this->can_sign,
            'can_deliver'    => $this->can_deliver,
            'can_email'      => $this->can_email,
            'can_sms'        => $this->can_sms,
            'signature_status' => $this->signature_status,
            'signature_path' => $this->signature_path,
            'signature_url'  => $this->signature_url,
            'signed_at'      => $this->signed_at,
            'signature_token'            => $this->signature_token,
            'signature_data'             => $this->signature_data,
            'signed_by_ip'               => $this->signed_by_ip,
            'signed_hash'                => $this->signed_hash,
            'signature_requested_at'     => $this->signature_requested_at,
            'signature_token_expires_at' => $this->signature_token_expires_at,
            'email_sent_at'              => $this->email_sent_at,
            'sms_sent_at'                => $this->sms_sent_at,
            'report'         => $this->report,
        ];
    }
}
