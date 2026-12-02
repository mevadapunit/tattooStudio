<?php

namespace App\Services;

use App\Models\ArtistData;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ArtistTokenService
{
    /**
     * Refresh an expired or invalid token
     */
    public function refreshToken($tokenRecord)
    {
        try {
            $currentToken = $this->decryptToken($tokenRecord->access_token);
            $appId = $tokenRecord->app_id;
            $appSecret = $tokenRecord->app_secret;

            // Check if we have app credentials
            if (!$appId || !$appSecret) {
                Log::warning("No app credentials for token refresh - artist: {$tokenRecord->artist_id}");
                return false;
            }

            // Exchange token for long-lived token
            $response = Http::get('https://graph.facebook.com/v18.0/oauth/access_token', [
                'grant_type' => 'fb_exchange_token',
                'client_id' => $appId,
                'client_secret' => $appSecret,
                'fb_exchange_token' => $currentToken
            ]);

            $data = $response->json();

            if (isset($data['access_token'])) {
                // Update token in database
               $tokenRecord->update([
                    'access_token' => $this->encryptToken($data['access_token']),
                    'expires_at' => isset($data['expires_in'])
                        ? Carbon::now('America/Los_Angeles')->addSeconds($data['expires_in'])
                        : Carbon::now('America/Los_Angeles')->addDays(60),
                    'updated_at' => Carbon::now('America/Los_Angeles')
                ]);

                Log::info("Token refreshed successfully for artist {$tokenRecord->artist_id}");
                return $data['access_token'];
            } else {
                Log::error("Token refresh failed: " . json_encode($data));
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Token refresh error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get Instagram data with auto-refresh
     */
    public function getInstagramData($artistId)
    {
        Log::info("Getting Instagram data for artist {$artistId}");

        $token = ArtistData::where('artist_id', $artistId)->first();

        if (!$token || !$token->access_token) {
            Log::warning("No Instagram token found for artist {$artistId}");
            return null;
        }

        // Check if Instagram account is linked
        if (!$token->instagram_account_id) {
            Log::warning("Instagram account not linked for artist {$artistId}");
            return null;
        }

        // Get fresh token (refresh if needed)
        $freshToken = $this->getFreshToken($token, 'Instagram');
        if (!$freshToken) {
            return null;
        }

        return [
            'access_token' => $freshToken,
            'instagram_account_id' => $token->instagram_account_id,
            'facebook_page_id' => $token->facebook_page_id,
            'instagram_username' => $token->instagram_username,
            'page_name' => $token->facebook_page_name,
            'token_record' => $token,
        ];
    }

    /**
     * Get Facebook Page data with auto-refresh
     */
    public function getFacebookPageData($artistId)
    {
        Log::info("Getting Facebook Page data for artist {$artistId}");

        $token = ArtistData::where('artist_id', $artistId)->first();

        if (!$token || !$token->access_token) {
            Log::warning("No Facebook Page token found for artist {$artistId}");
            return null;
        }

        // Check if Facebook Page is linked
        if (!$token->facebook_page_id) {
            Log::warning("Facebook Page not linked for artist {$artistId}");
            return null;
        }

        // Step 1: Fresh User/System User token lo (refresh if needed)
        $freshUserToken = $this->getFreshToken($token, 'FacebookPage');
        if (!$freshUserToken) {
            return null;
        }

        // Step 2: User token se Page token exchange karo
        $pageAccessToken = $this->exchangeForPageToken(
            $freshUserToken,
            $token->facebook_page_id
        );

        if (!$pageAccessToken) {
            Log::error("Failed to exchange for Page token for artist {$artistId}");
            return null;
        }

        return [
            'access_token' => $pageAccessToken,
            'page_id' => $token->facebook_page_id,
            'page_name' => $token->facebook_page_name,
            'token_record' => $token,
        ];
    }

    /**
     * Exchange User/System User token for a Page Access Token
     */
    private function exchangeForPageToken($userToken, $pageId)
    {
        try {
            $response = Http::timeout(15)->get(
                'https://graph.facebook.com/v18.0/me/accounts',
                [
                    'access_token' => $userToken,
                    'fields' => 'id,name,access_token'
                ]
            );

            if ($response->failed()) {
                Log::error("Failed to fetch pages list: " . $response->body());
                return null;
            }

            $pages = $response->json('data') ?? [];

            foreach ($pages as $page) {
                if ($page['id'] == $pageId) {
                    Log::info("Page token exchanged successfully for page ID: {$pageId}");
                    return $page['access_token']; // <-- Ye Page Access Token hai
                }
            }

            Log::error("Page ID {$pageId} not found in user's pages list");
            return null;

        } catch (\Throwable $e) {
            Log::error("Page token exchange failed: " . $e->getMessage());
            return null;
        }
    }
    /**
     * Get fresh token - check and refresh if needed
     */
    private function getFreshToken($tokenRecord, $platform)
    {
        $currentToken = $this->decryptToken($tokenRecord->access_token);

        // Check if token needs refresh
        if ($this->isTokenExpired($currentToken) || !$this->verifyToken($tokenRecord, $platform)) {
            Log::info("Token needs refresh for artist {$tokenRecord->artist_id}, platform: {$platform}");
            $refreshed = $this->refreshToken($tokenRecord);
            if ($refreshed) {
                return $refreshed;
            } else {
                return false;
            }
        }

        return $currentToken;
    }

    /**
     * Check if token is expired or about to expire
     */
    private function isTokenExpired($token): bool
    {
        // Check if token starts with EAAD (should always be true for valid tokens)
        if (!str_starts_with($token, 'EAAD')) {
            return true;
        }

        // Check expiration from database
        $tokenRecord = ArtistData::where('access_token', $this->encryptToken($token))->first();
        if ($tokenRecord && $tokenRecord->expires_at) {
            return Carbon::now('America/Los_Angeles')->gte(
                Carbon::parse($tokenRecord->expires_at)->timezone('America/Los_Angeles')->subDays(7)
            );
        }

        return false;
    }

    /**
     * ==============================
     * POSTING METHODS
     * ==============================
     */

    /**
     * Post to Instagram with better error handling
     */
    public function postToInstagram($artistId, $content, $imageUrl = null)
    {
        $instagramData = $this->getInstagramData($artistId);
        if (!$instagramData) {
            return ['success' => false, 'message' => 'No valid Instagram token or account not linked'];
        }

        try {
            $accessToken = $instagramData['access_token'];
            $instagramAccountId = $instagramData['instagram_account_id'];

            if (!$instagramAccountId) {
                Log::error("No Instagram account ID found for artist {$artistId}");
                return ['success' => false, 'message' => 'Instagram account not linked'];
            }

            // First create media container (for image posts)
            if ($imageUrl) {
                Log::info("Creating Instagram media container for artist {$artistId}");

                $mediaResponse = Http::timeout(30)
                    ->post("https://graph.facebook.com/v18.0/{$instagramAccountId}/media", [
                        'image_url' => $imageUrl,
                        'caption' => $content,
                        'access_token' => $accessToken
                    ]);

                $mediaResponseData = $mediaResponse->json();

                if ($mediaResponse->failed()) {
                    Log::error("Instagram media upload failed: " . json_encode($mediaResponseData));

                    // Check for specific errors
                    if (isset($mediaResponseData['error']['code'])) {
                        switch ($mediaResponseData['error']['code']) {
                            case 100:
                                return ['success' => false, 'message' => 'Invalid image URL or image not accessible'];
                            case 9004:
                                return [
                                    'success' => false,
                                    'message' => 'Instagram cannot download the image',
                                    'detail' => 'Image URL must be publicly accessible. Facebook/Instagram servers cannot access localhost URLs.',
                                    'solution' => 'Use cloud storage (S3, Cloudinary) or deploy to public server'
                                ];
                        }
                    }

                    return ['success' => false, 'message' => 'Media upload failed', 'error' => $mediaResponseData];
                }

                if (!isset($mediaResponseData['id'])) {
                    Log::error("Instagram media response missing ID: " . json_encode($mediaResponseData));
                    return ['success' => false, 'message' => 'Media upload response missing ID'];
                }

                $mediaId = $mediaResponseData['id'];
                Log::info("Instagram media created with ID: {$mediaId}");

                // Wait a moment for processing (Instagram sometimes needs time)
                sleep(5);

                // Then publish the media
                Log::info("Publishing Instagram media {$mediaId}");
                $publishResponse = Http::timeout(30)
                    ->post("https://graph.facebook.com/v18.0/{$instagramAccountId}/media_publish", [
                        'creation_id' => $mediaId,
                        'access_token' => $accessToken
                    ]);

                $publishData = $publishResponse->json();

                if ($publishResponse->successful()) {
                    Log::info("Instagram post published successfully: " . json_encode($publishData));
                    return ['success' => true, 'message' => 'Instagram post published', 'data' => $publishData];
                } else {
                    Log::error("Instagram publish failed: " . json_encode($publishData));
                    return ['success' => false, 'message' => 'Publish failed', 'error' => $publishData];
                }
            } else {
                // Text-only post
                Log::info("Creating text-only Instagram post for artist {$artistId}");

                $response = Http::timeout(30)
                    ->post("https://graph.facebook.com/v18.0/{$instagramAccountId}/media", [
                        'media_type' => 'IMAGE',
                        'caption' => $content,
                        'access_token' => $accessToken
                    ]);

                $responseData = $response->json();

                if ($response->successful()) {
                    Log::info("Instagram text post created successfully");
                    return ['success' => true, 'message' => 'Instagram post created', 'data' => $responseData];
                } else {
                    Log::error("Instagram text post failed: " . json_encode($responseData));
                    return ['success' => false, 'message' => 'Post creation failed', 'error' => $responseData];
                }
            }
        } catch (\Exception $e) {
            Log::error("Instagram posting error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Instagram posting error: ' . $e->getMessage()];
        }
    }

    /**
     * Post to Facebook Page - supports both URL upload and file upload
     */
    public function postToFacebookPage($artistId, $content, $imagePath = null, $isUrl = true, $messageTags = [])
    {
        $pageData = $this->getFacebookPageData($artistId);
        if (!$pageData) {
            return ['success' => false, 'message' => 'No valid Facebook Page token or page not linked'];
        }

        try {
            $accessToken = $pageData['access_token'];
            $pageId = $pageData['page_id'];

            if (!$pageId) {
                Log::error("No Facebook Page ID found for artist {$artistId}");
                return ['success' => false, 'message' => 'Facebook Page not linked'];
            }

            $postData = [
                'message' => $content,
                'access_token' => $accessToken
            ];

            // Add message_tags if provided (for tagging pages)
            if (!empty($messageTags)) {
                $postData['message_tags'] = $messageTags;
            }

            if ($imagePath) {
                if ($isUrl) {
                    // Method 1: Upload via URL (when image is on public server)
                    Log::info("Posting photo to Facebook Page via URL for artist {$artistId}");

                    $postData['url'] = $imagePath;
                    $response = Http::timeout(30)
                        ->post("https://graph.facebook.com/v18.0/{$pageId}/photos", $postData);
                } else {
                    // Method 2: Upload file directly (when image is on local server)
                    Log::info("Posting photo to Facebook Page via file upload for artist {$artistId}");

                    // Check if file exists
                    if (!file_exists($imagePath)) {
                        return ['success' => false, 'message' => 'Image file not found: ' . $imagePath];
                    }

                    $response = Http::timeout(60)
                        ->attach('source', fopen($imagePath, 'r'))
                        ->post("https://graph.facebook.com/v18.0/{$pageId}/photos", $postData);
                }
            } else {
                // Text-only post
                Log::info("Posting text to Facebook Page {$pageId} for artist {$artistId}");

                $response = Http::timeout(30)
                    ->post("https://graph.facebook.com/v18.0/{$pageId}/feed", $postData);
            }

            $responseData = $response->json();

            if ($response->successful()) {
                Log::info("Facebook Page post published successfully: " . json_encode($responseData));
                return ['success' => true, 'message' => 'Facebook Page post published', 'data' => $responseData];
            } else {
                Log::error("Facebook Page post failed: " . json_encode($responseData));

                // Check for specific errors
                $errorMessage = 'Post failed';
                if (isset($responseData['error']['message'])) {
                    $errorMessage = $responseData['error']['message'];
                }

                return ['success' => false, 'message' => $errorMessage, 'error' => $responseData];
            }
        } catch (\Exception $e) {
            Log::error("Facebook Page posting error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Facebook Page posting error: ' . $e->getMessage()];
        }
    }

    /**
     * Post to both platforms with proper handling
     */
    public function postToBothPlatforms($artistId, $content, $localImagePath)
    {
        $results = [];

        Log::info("Starting dual-platform post for artist {$artistId}");

        // First, try to upload image to cloud storage for Instagram
        $publicImageUrl = $this->getPublicImageUrl($localImagePath);

        if (!$publicImageUrl) {
            // If we can't get a public URL, Instagram will fail
            Log::warning("Cannot get public URL for Instagram. Will only attempt Facebook Page file upload.");

            // Try Facebook Page with file upload
            $pageResult = $this->postToFacebookPage($artistId, $content, $localImagePath, false);
            $results['facebook_page'] = $pageResult;
            $results['instagram'] = [
                'success' => false,
                'message' => 'Instagram requires publicly accessible image URL. Use cloud storage or public server.',
                'solution' => 'Configure cloud storage (S3) in config/filesystems.php'
            ];
        } else {
            // We have a public URL, try both platforms
            Log::info("Using public URL for Instagram: {$publicImageUrl}");

            // 1. Instagram (requires public URL)
            try {
                Log::info("Starting Instagram post with public URL for artist {$artistId}");
                $instagramResult = $this->postToInstagram($artistId, $content, $publicImageUrl);
                $results['instagram'] = $instagramResult;
                Log::info("Instagram result: " . ($instagramResult['success'] ? 'Success' : 'Failed'));
            } catch (\Exception $e) {
                Log::error("Instagram posting exception: " . $e->getMessage());
                $results['instagram'] = ['success' => false, 'message' => $e->getMessage()];
            }

            // 2. Facebook Page (can use either URL or file upload)
            try {
                Log::info("Starting Facebook Page post for artist {$artistId}");
                // Try with URL first
                $pageResult = $this->postToFacebookPage($artistId, $content, $publicImageUrl, true);

                if (!$pageResult['success']) {
                    // If URL fails, try file upload
                    Log::info("Facebook Page URL upload failed, trying file upload");
                    $pageResult = $this->postToFacebookPage($artistId, $content, $localImagePath, false);
                }

                $results['facebook_page'] = $pageResult;
                Log::info("Facebook Page result: " . ($pageResult['success'] ? 'Success' : 'Failed'));
            } catch (\Exception $e) {
                Log::error("Facebook Page posting exception: " . $e->getMessage());
                $results['facebook_page'] = ['success' => false, 'message' => $e->getMessage()];
            }
        }

        // Summary
        $successCount = collect($results)->where('success', true)->count();
        Log::info("Posting completed for artist {$artistId}. Success: {$successCount}/2");

        return [
            'results' => $results,
            'summary' => [
                'total_attempted' => count($results),
                'successful' => $successCount,
                'failed' => count($results) - $successCount
            ]
        ];
    }

    public function getPublicImageUrl($localImagePath)
    {
        // Check if it's already a full URL
        if (filter_var($localImagePath, FILTER_VALIDATE_URL)) {
            return $localImagePath;
        }

        // Check if using cloud storage
        if (config('filesystems.default') === 's3') {
            return Storage::disk('s3')->url($localImagePath);
        }

        // Check if using public disk with public URL
        $appUrl = config('app.url');

        // Check if app URL is publicly accessible (not localhost)
        $parsedUrl = parse_url($appUrl);
        $host = strtolower($parsedUrl['host'] ?? '');

        $isLocalhost = in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1']) ||
                      strpos($host, '192.168.') === 0 ||
                      strpos($host, '10.') === 0;

        if (!$isLocalhost) {
            // App is on public server
            if (strpos($localImagePath, 'storage/') === 0) {
                return asset($localImagePath);
            }
            return asset('storage/' . $localImagePath);
        }

        // Localhost - try to use ngrok if configured
        $ngrokUrl = config('app.ngrok_url');
        if ($ngrokUrl) {
            if (strpos($localImagePath, 'storage/') === 0) {
                return rtrim($ngrokUrl, '/') . '/' . $localImagePath;
            }
            return rtrim($ngrokUrl, '/') . '/storage/' . $localImagePath;
        }

        // No public URL available
        Log::warning("No public URL available for image: {$localImagePath}");
        return null;
    }

    /**
     * ==============================
     * TOKEN VERIFICATION (UPDATED - with platform parameter)
     * ==============================
     */
    private function verifyToken($tokenRecord, $platform): bool
    {
        try {
            $accessToken = $this->decryptToken($tokenRecord->access_token);

            // Check token format
            if (!str_starts_with($accessToken, 'EAAD') && !str_starts_with($accessToken, 'EAAP')) {
                Log::warning("Token format invalid: " . substr($accessToken, 0, 20) . "...");
                return false;
            }

            // Test API endpoint based on platform
            $testEndpoint = match($platform) {
                'Instagram' => $tokenRecord->instagram_account_id
                    ? "/{$tokenRecord->instagram_account_id}?fields=id"
                    : "/me/accounts?fields=id,name,instagram_business_account",
                'FacebookPage' => $tokenRecord->facebook_page_id
                    ? "/{$tokenRecord->facebook_page_id}?fields=id"
                    : "/me/accounts?fields=id,name",
                default => null,
            };

            if (!$testEndpoint) {
                return false;
            }

            $response = Http::timeout(10)
                ->withToken($accessToken)
                ->get("https://graph.facebook.com/v18.0{$testEndpoint}");

            return $response->successful();

        } catch (\Throwable $e) {
            Log::warning("Token verification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * ==============================
     * ENCRYPTION/DECRYPTION
     * ==============================
     */
    private function encryptToken($token)
    {
        try {
            return Crypt::encryptString($token);
        } catch (\Throwable $e) {
            Log::error("Failed to encrypt token: " . $e->getMessage());
            return $token;
        }
    }

    private function decryptToken($encryptedToken)
    {
        try {
            return Crypt::decryptString($encryptedToken);
        } catch (\Throwable $e) {
            return $encryptedToken;
        }
    }

    /**
     * Schedule automatic token refresh (call this via cron job)
     */
    public function refreshExpiredTokens()
    {
        $tokens = ArtistData::whereNotNull('access_token')
                            ->where(function($query) {
                                $query->where('expires_at', '<=', Carbon::now('America/Los_Angeles')->addDays(7))
                                      ->orWhereNull('expires_at');
                            })
                            ->get();

        foreach ($tokens as $token) {
            $this->refreshToken($token);
        }

        Log::info("Scheduled token refresh completed. Processed: " . $tokens->count() . " tokens.");
    }

    /**
     * Debug function to check token status
     */
    public function debugTokenStatus($artistId)
    {
        $token = ArtistData::where('artist_id', $artistId)->first();

        if (!$token) {
            return [
                'has_data' => false,
                'message' => 'No artist data found'
            ];
        }

        return [
            'has_data' => true,
            'has_access_token' => !empty($token->access_token),
            'has_instagram' => !empty($token->instagram_account_id),
            'has_facebook_page' => !empty($token->facebook_page_id),
            'instagram_account_id' => $token->instagram_account_id,
            'facebook_page_id' => $token->facebook_page_id,
            'expires_at' => $token->expires_at,
        ];
    }

    /**
     * Check if artist has social media tokens configured
     */
    public function hasSocialTokens($artistId)
    {
        $token = ArtistData::where('artist_id', $artistId)->first();

        if (!$token || !$token->access_token) {
            return false;
        }

        // Check if at least one platform is configured
        return $token->instagram_account_id || $token->facebook_page_id;
    }
}