<?php

namespace App\Http\Controllers\Spa\Showcase;

use App\core\carousel\CarouselInterface;
use App\Models\Carousel;

/**
 * Profile carousel images. Replaces Admin\Carousel\CarouselController (carousels.*) and
 * artist\CarouselController (getArtistWiseCarousel, cgetForm, uploadArtistWiseCarousel,
 * getArtistWiseCarouseledit, updateArtistWiseCarousel, destroyCarousel).
 * Files: public/storage/Carousel via CarouselRepository.
 */
class CarouselController extends ScheduledImageController
{
    public function __construct(private CarouselInterface $carousels)
    {
    }

    protected function model(): string
    {
        return Carousel::class;
    }

    protected function repo(): object
    {
        return $this->carousels;
    }

    protected function fileColumn(): string
    {
        return 'carousel';
    }

    protected function folder(): string
    {
        return 'Carousel';
    }

    protected function noun(): string
    {
        return 'Carousel image';
    }

    /** Artist upload had a 2 MB cap in Blade; the admin / sales form didn't. */
    protected function imageRules(bool $creating): array
    {
        return array_values(array_filter([$creating ? 'required' : 'nullable', 'image', 'mimes:jpeg,png,jpg,gif', $creating && $this->role() === 'ARTIST' ? 'max:2048' : null]));
    }

    protected function imageMessages(): array
    {
        return ['image.required' => 'The carousel image field is required.', 'image.max' => 'The carousel image must be less than 2MB in size.'];
    }
}
