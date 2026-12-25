<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Metadata-only factory. Seeders copy a real fixture file and override
 * path / size / checksum / mime_type.
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        $stored = Str::uuid().'.pdf';

        return [
            'organization_id' => Organization::factory(),
            'owner_id' => null,
            'category' => $this->faker->randomElement(Document::CATEGORIES),
            'title' => $this->faker->randomElement(['Master Services Agreement', 'Commercial Proposal', 'Tax Invoice', 'Quarterly Report', 'Statement of Work']),
            'original_name' => 'document.pdf',
            'stored_name' => $stored,
            'disk' => 'local',
            'path' => 'documents/'.$stored,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size' => 1024,
            'checksum' => null,
            'visibility' => $this->faker->randomElement(Document::VISIBILITIES),
            'description' => $this->faker->optional(0.5)->sentence(),
            'is_demo' => false,
        ];
    }
}
