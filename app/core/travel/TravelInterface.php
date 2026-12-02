<?php

namespace App\core\travel;

interface TravelInterface
{
    public function getAllTravelDestinations($request);
    public function getTravelDestinationsByArtist($artistId);
    public function storeTravelDestination(array $data);
    public function getSingleTravelDestination($id);
    public function updateTravelDestination($id, array $data);
    public function deleteTravelDestination($id);
    public function getActiveTravelDestinations($artistId);
    public function getTravelingArtists($request);
}