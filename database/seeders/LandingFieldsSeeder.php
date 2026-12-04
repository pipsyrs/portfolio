<?php

namespace Database\Seeders;

use App\Models\Certification;
use App\Models\Profile;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Fills landing-page fields that are still empty with the copy the site shipped with,
 * so they can be edited in the dashboard. Never overwrites a value that is already set.
 */
class LandingFieldsSeeder extends Seeder
{
    private const PROFILE = [
        'availability' => 'Available for freelance · Q1 2027',
        'about' => '<p>I started building websites for local businesses in Bandung and never stopped. Today I design and ship full-stack products, mostly with Laravel on the backend and Next.js on the frontend.</p><p>I care about the parts users never see but always feel: fast pages, clear data models, and servers that stay up under real traffic. I like owning a feature end to end, from the database schema to the deploy pipeline.</p><p>When I\'m not coding, I\'m usually tuning a home-lab server or writing notes about what I learned on the last project.</p>',
        'stat_projects' => '40+',
        'stat_clients' => '25',
        'stat_uptime' => '99.9%',
    ];

    private const PROJECT_ROLES = [
        'iramura' => 'Full-stack Developer',
        'simpeg-non-asn' => 'Full-stack Developer',
        'ult-lldikti' => 'Full-stack Developer',
        'outsourcing' => 'Full-stack Developer',
        'internship' => 'Full-stack Developer',
        'kknt' => 'Full-stack Developer',
        'kopi-sawah' => 'Frontend Developer',
    ];

    private const CERTIFICATIONS = [
        'Junior Web Developer' => [
            'description' => '<p>National competency certification from Indonesia’s Professional Certification Authority (BNSP).</p>',
            'skills' => ['Structured programming', 'OOP', 'Database design', 'Web app development'],
        ],
    ];

    public function run(): void
    {
        $profile = Profile::query()->first();
        if ($profile) {
            $this->fillEmpty($profile, self::PROFILE);
        }

        foreach (self::PROJECT_ROLES as $slug => $role) {
            $project = Project::query()->where('slug', $slug)->first();
            if ($project) {
                $this->fillEmpty($project, ['role' => $role]);
            }
        }

        foreach (self::CERTIFICATIONS as $name => $values) {
            $certification = Certification::query()->where('name', $name)->first();
            if ($certification) {
                $this->fillEmpty($certification, $values);
            }
        }
    }

    /** @param array<string, mixed> $values */
    private function fillEmpty(Model $model, array $values): void
    {
        foreach ($values as $field => $value) {
            if (blank($model->{$field})) {
                $model->{$field} = $value;
            }
        }
        if ($model->isDirty()) {
            $model->save();
        }
    }
}
