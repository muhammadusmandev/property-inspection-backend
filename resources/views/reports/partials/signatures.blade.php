
<style>
    .signatures-section {
        margin-bottom: 40px;
    }

    .signature-contact {
        border: 1px solid #d3d3d3;
        border-left: 6px solid #06a8d8;
        padding: 20px 22px;
        margin-bottom: 20px;
        color: #535353;
        page-break-inside: avoid;
    }

    .signature-contact-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e5e5e5;
    }

    .signature-contact-header h3 {
        font-size: 17px;
        font-weight: 500;
        color: #535353;
        text-transform: capitalize;
    }

    .signature-contact-status {
        font-size: 12px;
        color: #777;
        text-transform: capitalize;
    }

    .signature-contact-details {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 20px;
    }

    .signature-detail {
        width: calc(50% - 10px);
        font-size: 14px;
        color: #535353;
    }

    .signature-detail strong {
        display: block;
        color: #5b5b5b;
        margin-bottom: 6px;
        font-weight: 600;
    }

    .signature-image-wrapper {
        border-top: 1px solid #e5e5e5;
        padding-top: 15px;
    }

    .signature-image-wrapper strong {
        display: block;
        font-size: 14px;
        color: #5b5b5b;
        margin-bottom: 12px;
    }

    .signature-image {
        max-width: 220px;
        max-height: 90px;
        object-fit: contain;
        display: block;
    }

    .signature-placeholder {
        height: 75px;
        display: flex;
        align-items: center;
        color: #999;
        font-size: 13px;
        font-style: italic;
        border-bottom: 1px dashed #d3d3d3;
        max-width: 350px;
    }

    .signature-signed-date {
        font-size: 12px;
        color: #777;
        margin-top: 10px;
    }
</style>

<div class="report-page-container page-break signatures-section">

    <h2 class="page-title" id="signatures">
        Signatures (Contacts)
    </h2>

    @forelse($report->contacts as $contact)

        <div class="signature-contact">

            <div class="signature-contact-header">

                <h3>
                    Signed by the {{ str_replace('_', ' ', $contact->contact_type) }}
                </h3>

                <span class="signature-contact-status">
                    {{ str_replace('_', ' ', $contact->signature_status) }}
                </span>

            </div>

            <div class="signature-contact-details">

                <div class="signature-detail">
                    <strong>Name</strong>
                    {{ $contact->name ?: 'N/A' }}
                </div>

                <div class="signature-detail">
                    <strong>Email</strong>
                    {{ $contact->email ?: 'N/A' }}
                </div>

                <div class="signature-detail">
                    <strong>Phone</strong>
                    {{ $contact->phone ?: 'N/A' }}
                </div>

                <div class="signature-detail">
                    <strong>Contact Type</strong>
                    {{ ucfirst(str_replace('_', ' ', $contact->contact_type)) }}
                </div>

            </div>

            <div class="signature-image-wrapper">

                <strong>Signature</strong>

                @if(
                    $contact->signature_status === 'signed' &&
                    $contact->signature_path &&
                    file_exists(public_path('storage/' . $contact->signature_path))
                )

                    <img
                        class="signature-image"
                        src="{{ image_to_base64_by_path(public_path('storage/' . $contact->signature_path)) }}"
                        alt="Contact Signature"
                    >

                    <div class="signature-signed-date">
                        Signed on:
                        {{ $contact->signed_at
                            ? $contact->signed_at->format('d M Y, h:i A')
                            : 'N/A'
                        }}
                    </div>

                @else

                    <div class="signature-placeholder">
                        {{ $contact->can_sign
                            ? 'Awaiting signature'
                            : 'Signature not required'
                        }}
                    </div>

                @endif

            </div>

        </div>

    @empty

        <p>No contacts have been added to this report.</p>

    @endforelse

</div>
