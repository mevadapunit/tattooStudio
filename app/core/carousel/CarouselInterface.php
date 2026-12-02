<?php
namespace App\core\carousel;

interface CarouselInterface {
    public function getAllBanners($request, $perPage = 10);
    public function getArtistBanners($request = null, $perPage = 10);
    public function storeBannerImage($data);
    public function deleteBannerImage($id);

}

