<?php

declare(strict_types=1);

namespace App\Http\Resources\Assessment;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The public verification view of a certificate.
 *
 * Public by design — anyone holding the code may confirm it — so it carries
 * only what the certificate itself states: no email, no user id, no session id.
 *
 * @mixin Certificate
 */
final class CertificateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'title' => $this->title,
            'scopeLabel' => $this->scope_label,
            'percent' => (float) $this->percent,
            'issuedAt' => $this->issued_at->toIso8601String(),
            'holderName' => $this->holder_name,
            'verified' => true,
        ];
    }
}
