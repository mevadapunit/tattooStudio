<?php

declare(strict_types=1);

namespace App\Http\Resources\Spa\People\Account;

use App\Models\ArtistAgreement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * GET /spa-api/artist-account/agreement: whether the signed-in artist has signed, who they are and
 * the latest signed agreement (with links to the PDF and signature when the files exist).
 *
 * @property-read User $resource
 */
final class AgreementResource extends JsonResource
{
    public static $wrap = null;

    public function __construct(User $artist, private readonly ?ArtistAgreement $agreement)
    {
        parent::__construct($artist);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $a = $this->agreement;

        return [
            'signed' => $this->resource->artist_verified === 'Verified',
            'artist' => ['name' => $this->resource->name, 'email' => $this->resource->email],
            'agreement' => $a ? [
                'id' => $a->id,
                'artistName' => $a->artist_name,
                'artistEmail' => $a->artist_email,
                'signedAt' => $a->signed_at ? Carbon::parse($a->signed_at, 'America/Los_Angeles')->format('Y-m-d\TH:i:s') : null,
                'pdfUrl' => $this->publicFile($a->agreement_pdf),
                'signatureUrl' => $this->publicFile($a->signature_image),
            ] : null,
        ];
    }

    private function publicFile(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? url('storage/'.$path) : null;
    }
}
