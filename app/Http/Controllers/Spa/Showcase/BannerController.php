<?php

namespace App\Http\Controllers\Spa\Showcase;

use App\core\banner\BannerInterface;
use App\Models\BannerImage;

/**
 * Profile banners. Replaces Admin\Banner\BannerController (banners.*) and artist\BannerController
 * (getArtistWiseBanner, bgetForm, uploadArtistWiseBanner, getArtistWiseBanneredit,
 * updateArtistWiseBanner, destroyBanner). Files: public/storage/BannerImage via BannerRepository.
 */
class BannerController extends ScheduledImageController
{
    public function __construct(private BannerInterface $banners)
    {
    }

    protected function model(): string
    {
        return BannerImage::class;
    }

    protected function repo(): object
    {
        return $this->banners;
    }

    protected function fileColumn(): string
    {
        return 'banner_image';
    }

    protected function folder(): string
    {
        return 'BannerImage';
    }

    protected function noun(): string
    {
        return 'Banner image';
    }

    protected function imageRules(bool $creating): array
    {
        return [$creating ? 'required' : 'nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048', 'dimensions:min_width=1200,min_height=600'];
    }

    protected function imageMessages(): array
    {
        return [
            'image.required' => 'The banner image field is required.',
            'image.mimes' => 'Only JPG, JPEG, and PNG files are allowed.',
            'image.max' => 'The banner image must be less than 2MB in size.',
            'image.dimensions' => 'The banner image must be at least 1200x600 pixels.',
        ];
    }
}
