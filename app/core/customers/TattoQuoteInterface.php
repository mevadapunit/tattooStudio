<?php
namespace App\core\customers;

interface TattoQuoteInterface {
    public function storeTattoQuoteData(array $data);
    public function updateQuoteData($id, array $data);
    public function getQuoteByBookingIdentifier(string $bookingIdentifier);
    public function getQuoteById(int $id);
}