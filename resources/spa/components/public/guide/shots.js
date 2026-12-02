import { asset } from '@/lib/utils';

/**
 * Screenshots in public/spa/app-setup-guide (WebP copies of Laravel's assets/app_images/imageN.png,
 * tokens blurred). [width, height, alt]; N = index + 1.
 */
export const SHOTS = [
    [955, 486, 'Slide: Create Facebook Account, log in or create an account'],
    [942, 528, 'Slide: Create Instagram Account, switch to a professional account and link it to Facebook'],
    [1366, 660, 'Facebook home with See more highlighted in the left menu'],
    [1366, 660, 'Facebook left menu with Pages highlighted'],
    [1366, 660, 'Facebook Pages screen with Create Page highlighted'],
    [1366, 660, 'Create dialog with Public Page highlighted'],
    [1366, 660, 'Create a Page form: page name, category and the Create Page button'],
    [1295, 896, 'Finish setting up your Page: contact and location details'],
    [1295, 896, 'Customise your Page: profile and cover photo'],
    [1339, 543, 'Page About tab: Page transparency showing the Page ID'],
    [1366, 660, 'Manage Page menu with Meta Business Suite highlighted'],
    [1333, 684, 'Meta Business Suite with asset_id in the address bar'],
    [1295, 896, 'Meta Business Suite: Connect to Instagram dialog'],
    [1366, 654, 'Business settings, People: the account has Full control'],
    [1278, 551, 'Edit info dialog: first name, surname and business email'],
    [1366, 660, 'Meta Business Suite menu with Settings highlighted'],
    [1366, 660, 'Business settings, Pages: person with full control and the Manage button'],
    [1366, 660, 'Manage assignments dialog with Full control switched on'],
    [1118, 319, 'Create a Meta for Developers account: verification code'],
    [1118, 319, 'Create a Meta for Developers account: confirm your email'],
    [1366, 660, 'Meta for Developers, My Apps with Create App highlighted'],
    [1366, 660, 'Create an app: app name and contact email'],
    [1366, 660, 'Create an app: use cases filtered to All'],
    [1366, 660, 'Create an app: the Other option under the use cases'],
    [1366, 660, 'Create an app: Business app type highlighted'],
    [1366, 660, 'Create an app: details and the Create app button'],
    [1440, 806, 'App dashboard: Set up next to Instagram'],
    [1716, 724, 'App dashboard: Set up next to Facebook Login for Business'],
    [1366, 660, 'Facebook Login for Business settings with Save changes highlighted'],
    [1366, 660, 'Web search for graph api explorer facebook with the developer link highlighted'],
    [832, 587, 'Graph API Explorer token menu with Get App Token highlighted'],
    [761, 503, 'Graph API Explorer token menu with Get Page Access Token highlighted'],
    [1366, 660, 'Graph API Explorer token menu with Get User Access Token highlighted'],
    [680, 600, 'Graph API Explorer permissions list, adding instagram_content_publish'],
    [1366, 660, 'me/accounts response listing your Pages and their IDs'],
    [831, 251, 'Query {page_id}?fields=instagram_business_account and its response'],
    [1366, 660, 'Response with the Instagram Business Account ID'],
    [1366, 660, 'me/permissions response with every permission granted'],
    [750, 237, 'Query for the Instagram account id and username'],
    [750, 237, 'me/accounts response'],
    [750, 237, 'instagram_business_account response for a Page'],
];

export const shotUrl = (n) => asset(`spa/app-setup-guide/image${n}.webp`);
export const SHOT_URLS = SHOTS.map((_, i) => shotUrl(i + 1));

/** provide/inject key: (n) => open screenshot n in the shared lightbox. */
export const OPEN_SHOT = Symbol('openShot');
