<?php

declare(strict_types=1);

namespace App\Domain\People\Support;

/** Option lists and legacy column names of the artist profile form (tattoome-next shared/schemas/people). */
final class ArtistProfileFields
{
    /** Week day → time_tables column prefix (legacy spellings kept). */
    public const DAYS = [
        'sunday' => 'sunday',
        'monday' => 'monday',
        'tuesday' => 'tuesday',
        'wednesday' => 'wednesday',
        'thursday' => 'thrusday',
        'friday' => 'friday',
        'saturday' => 'saterday',
    ];

    /** Form key → artist_data column ('yes' / 'no'). */
    public const AMENITIES = [
        'walkInWelcome' => 'walk_in_welcome',
        'certifiedProfessionals' => 'certified_professionals',
        'consultationAvailable' => 'consultation_available',
        'parking' => 'parking',
        'airConditioned' => 'air_conditioned',
        'waterAvailable' => 'water_available',
        'coffeeAvailable' => 'coffee_available',
        'maskWorn' => 'mask_worn',
        'vaccinatedStaff' => 'vaccinated_staff',
        'wheelchairAccessible' => 'wheel_chair_accessible',
        'bikeParking' => 'bike_parking',
        'wifiAvailable' => 'wifi_available',
        'artistOfTheYear' => 'artist_of_the_year',
    ];

    public const LANGUAGES = ['English', 'Spanish', 'French', 'Italian', 'Chinese', 'Farsi', 'Other'];

    public const PAYMENT_METHODS = ['Cash', 'Check', 'CC', 'Venmo', 'Zelle', 'CashApp', 'Paypal', 'ApplePay', 'GooglePay'];

    public const WONT_DO = [
        'Offensive or Hate Symbols', 'Copyrighted Material', 'Inappropriate Imagery', 'Eyes', 'Genitals', 'Inner Lips',
        'Armpits', 'Bottom Of Foot', 'Palms', 'Toes', 'Breasts', 'Gang Symbols',
    ];

    public const UNIQUE_OFFERINGS = [
        'Burns', 'Cover Ups', 'Free Hand', 'Hand Poke', 'Mastectomy', 'Melanated Skin', 'Phalloplasty', 'Scars', 'Tebori',
        'Top Surgery', 'Vegan Ink', 'Vitiligo',
    ];

    public const CC_FEES = ['1', '2', '3'];

    /** Legacy rows store hours as "HH:MM:SS"; both 00:00 means closed. */
    public const CLOSED = '00:00';

    /** @return list<string> CSV column → clean list */
    public static function csv(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $v): bool => $v !== ''));
    }
}
