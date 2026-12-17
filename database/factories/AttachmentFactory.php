<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Run;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'run_id' => Run::factory(),
            'disk' => 'local',
            'path' => 'attachments/'.fake()->uuid().'.png',
            'original_name' => 'sample.png',
            'mime' => 'image/png',
            'size' => 1024,
            'expires_at' => now()->addHours(24),
        ];
    }
}
