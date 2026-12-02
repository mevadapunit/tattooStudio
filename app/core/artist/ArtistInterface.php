<?php
namespace App\core\artist;

interface ArtistInterface {
     
    public function getAllArtist($re = null);
    public function fetchAllArtists($re = null);
    public function storeArtistData(array $data, $timeData, $artistData);
    public function getSingleArtist($id);
    public function updateArtist($data,$id, $timeData, $artistData, $close);
    public function deleteArtist($id);
    public function getAllArtistss($re);
    
    public function getFilteredArtistsWeb($filters = []);
    public function getArtistByUsername($username);
    public function getArtistCarousels($artistId); 
    public function getArtistsLocator($filters = []);
    
}