<?php

namespace Database\Seeders;

use App\Models\Career;
use App\Models\Certification;
use App\Models\InfraTool;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Specialist;
use App\Models\TechStack;
use App\Support\RichText;
use Illuminate\Database\Seeder;

/** Initial content taken from the landing page copy (../landing-page/src/content/en.ts). Runs once. */
class PortfolioContentSeeder extends Seeder
{
    public function run(): void
    {
        if (Profile::query()->exists()) {
            return;
        }

        Profile::query()->create([
            'full_name' => 'Apip Rahman Syahidan',
            'headline' => 'Full-stack Developer (Laravel & Next.js)',
            'bio' => 'Full-stack developer turning Laravel backends and Next.js frontends into products that load fast and stay up under real traffic.',
            'location' => 'Bandung, Indonesia',
            'years_experience' => 6,
            'email' => 'hello@apiprahman.dev',
            'github_url' => 'https://github.com/apiprahman',
            'linkedin_url' => 'https://www.linkedin.com/in/apiprahman',
            'x_url' => 'https://x.com/apiprahman',
        ]);

        $tech = collect([
            ['Laravel', 'framework', '#FF2D20'], ['PHP', 'language', '#777BB4'], ['Next.js', 'framework', '#111827'],
            ['React', 'library', '#61DAFB'], ['TypeScript', 'language', '#3178C6'], ['JavaScript', 'language', '#F7DF1E'],
            ['Tailwind CSS', 'framework', '#06B6D4'], ['Bootstrap', 'framework', '#7952B3'], ['Livewire', 'framework', '#FB70A9'],
            ['Alpine.js', 'library', '#77C1D2'],
        ])->mapWithKeys(fn ($t) => [$t[0] => TechStack::query()->create(['name' => $t[0], 'type' => $t[1], 'color' => $t[2]])->id]);

        $infra = collect([
            ['Docker', 'container'], ['AWS', 'cloud'], ['Vercel', 'cloud'], ['GitHub Actions', 'ci_cd'], ['aaPanel', 'server'],
            ['Nginx', 'server'], ['MySQL', 'database'], ['PostgreSQL', 'database'], ['Redis', 'database'], ['Figma', 'other'],
        ])->mapWithKeys(fn ($t) => [$t[0] => InfraTool::query()->create(['name' => $t[0], 'category' => $t[1]])->id]);

        foreach ([
            ['Product Engineering', 'End-to-end web apps from schema and auth to a polished, tested interface.', 'code'],
            ['APIs & Backends', 'REST APIs, queues, payments and integrations that stay fast under load.', 'database'],
            ['Performance Optimisation', 'Profiling slow queries, heavy bundles and Core Web Vitals.', 'zap'],
        ] as [$name, $description, $icon]) {
            Specialist::query()->create(['name' => $name, 'description' => RichText::fromLegacy($description), 'icon' => $icon]);
        }

        $careers = [
            ['LLDIKTI Wilayah IV', 'Full-stack Developer', 'contract', 'Remote', '2025-08-01', '2026-01-31',
                "Designed and built Laravel + MySQL web apps that digitised the agency’s day-to-day operations.\nShipped the staff outsourcing system, internship management and the Integrated Service Unit (ULT) platform.\nDeployed to public VPS servers with aaPanel and ran progress reviews with end users.",
                ['Laravel', 'PHP']],
            ['Dinas Lingkungan Hidup Kabupaten Majalengka', 'Full-stack Developer Intern', 'internship', 'Majalengka', '2024-02-01', '2024-08-31',
                "Analysed operational bottlenecks and designed digital solutions that fit field staff’s needs.\nBuilt a non-civil-servant staff management system with Next.js and PostgreSQL.\nReplaced paper sign-in sheets with QR-code attendance, cutting queue time.",
                ['Next.js', 'TypeScript']],
        ];
        foreach ($careers as [$company, $position, $type, $location, $start, $end, $description, $stack]) {
            Career::query()->create([
                'company' => $company, 'position' => $position, 'employment_type' => $type, 'location' => $location,
                'start_date' => $start, 'end_date' => $end, 'is_current' => false, 'description' => RichText::fromLegacy($description, lines: true),
            ])->techStacks()->sync($tech->only($stack)->values());
        }

        foreach ([
            ['Product Engineering', 'code', 'End-to-end web apps with Laravel and Next.js -from schema, auth and billing to a polished, tested interface.', '6–12 weeks · fixed scope'],
            ['APIs & Backends', 'database', 'REST and GraphQL APIs, queues, payments and third-party integrations that stay fast under real load.', 'Monthly retainer or per milestone'],
            ['Performance Rescue', 'zap', 'Profiling slow queries, heavy bundles and poor Core Web Vitals -with before/after numbers you can show.', '2–3 week audit + fixes'],
        ] as $i => [$title, $icon, $short, $meta]) {
            Service::query()->create([
                'title' => $title, 'icon' => $icon, 'short_description' => mb_strimwidth($short, 0, 160, '…'),
                'description' => RichText::fromLegacy($meta), 'sort_order' => $i + 1, 'is_active' => true,
            ]);
        }

        $projects = [
            ['IRAMURA B2B Marketplace', 'iramura', 'Redeveloped an export-trade marketplace -products, transactions and users.', 'web_app', 'PT. Angkasa Raya', 2026, true, ['Laravel', 'PHP'], ['MySQL']],
            ['SIMPEG Non-ASN', 'simpeg-non-asn', 'GPS and QR attendance plus staff records for non-civil-servant employees.', 'web_app', 'DLH Majalengka', 2024, true, ['Next.js', 'Tailwind CSS', 'TypeScript'], ['PostgreSQL']],
            ['Integrated Service Unit (ULT)', 'ult-lldikti', 'Faster service queues with structured, auditable records.', 'web_app', 'LLDIKTI Wilayah IV', 2025, false, ['Laravel', 'Bootstrap'], ['MySQL', 'aaPanel']],
            ['Staff Outsourcing System', 'outsourcing', 'Redesigned outsourcing workflows for faster day-to-day operations.', 'web_app', 'LLDIKTI Wilayah IV', 2026, false, ['Laravel'], ['MySQL']],
            ['Internship Management System', 'internship', 'Rebuilt registration, participant and admin flows; deployed on VPS.', 'web_app', 'LLDIKTI Wilayah IV', 2026, false, ['Laravel'], ['MySQL', 'aaPanel']],
            ['KKNT System', 'kknt', 'Re-architected the thematic community-service programme for simpler data management.', 'web_app', 'LLDIKTI Wilayah IV', 2026, false, ['Laravel', 'PHP'], ['MySQL']],
            ['Kopi Sawah Landing Page', 'kopi-sawah', 'SEO-optimised, responsive landing page for a restaurant, coffee shop and English course.', 'landing_page', 'PT. Angkasa Raya', 2026, false, ['Laravel'], []],
        ];
        foreach ($projects as [$title, $slug, $summary, $category, $client, $year, $featured, $stack, $tools]) {
            $project = Project::query()->create([
                'title' => $title, 'slug' => $slug, 'summary' => $summary,
                'description' => '<h2>Overview</h2><p>'.e($summary).'</p>',
                'status' => 'published', 'is_featured' => $featured, 'category' => $category,
                'client' => $client, 'year' => $year, 'published_at' => now(),
            ]);
            $project->techStacks()->sync($tech->only($stack)->values());
            $project->infraTools()->sync($infra->only($tools)->values());
        }

        Certification::query()->create([
            'name' => 'Junior Web Developer', 'issuer' => 'LSP Informatika · BNSP',
            'issue_date' => '2024-01-01', 'expiry_date' => '2027-01-01',
            'credential_id' => '62019 2513 4 0031154 2024',
        ]);

        Setting::put([
            'site_name' => 'Apip Rahman',
            'tagline' => 'Web apps built to scale.',
            'meta_title' => 'Apip Rahman - Full-stack Developer (Laravel & Next.js)',
            'meta_description' => 'Full - stack developer turning Laravel backends and Next.js frontends into products that load fast and stay up under real traffic.',
            'contact_email' => 'hello@apiprahman.dev',
        ]);
    }
}
