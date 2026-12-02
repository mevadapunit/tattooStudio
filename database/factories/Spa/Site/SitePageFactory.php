<?php

declare(strict_types=1);

namespace Database\Factories\Spa\Site;

use App\Models\Spa\Site\SitePage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SitePage> */
final class SitePageFactory extends Factory
{
    protected $model = SitePage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = ucfirst(fake()->unique()->words(3, true));

        return [
            'kind' => 'CONTENT',
            'path' => 'test-'.fake()->unique()->slug(3),
            'title' => $title,
            'status' => 'PUBLISHED',
            'locked_path' => false,
            'hero' => ['title' => $title],
            'blocks' => [['t' => 'section', 'boxed' => true, 'c' => [['t' => 'p', 'html' => 'Hello <strong>world</strong>']]]],
            'seo_title' => null,
            'seo_description' => 'A test page.',
            'noindex' => false,
        ];
    }

    public function hidden(): self
    {
        return $this->state(['status' => 'HIDDEN']);
    }

    public function app(): self
    {
        return $this->state(['kind' => 'APP', 'locked_path' => true, 'blocks' => null, 'fields' => []]);
    }
}
