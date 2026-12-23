<?php

namespace Database\Seeders;

use App\Models\SupportLink;
use Illuminate\Database\Seeder;

class SupportLinkSeeder extends Seeder
{
    /**
     * Seed creator support, affiliate tools, and social links for Heddy Kurniawan (HK).
     */
    public function run(): void
    {
        $links = [
            // Direct Support
            [
                'section' => 'direct_support',
                'title' => 'Support on Ko-fi',
                'subtitle' => 'Buy me a coffee to help cover daily LLM summarization & hosting costs.',
                'url' => 'https://ko-fi.com/serohk',
                'badge_text' => 'One-time',
                'is_highlighted' => true,
                'is_affiliate' => false,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'section' => 'direct_support',
                'title' => 'Trakteer (Indonesia)',
                'subtitle' => 'Local-friendly tip jar supporting QRIS, GoPay, OVO, and bank transfer.',
                'url' => 'https://trakteer.id/serohk',
                'badge_text' => 'Local Tip',
                'is_highlighted' => false,
                'is_affiliate' => false,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'section' => 'direct_support',
                'title' => 'GitHub Sponsors',
                'subtitle' => 'Back open-source web tools and future HK.AI features with zero platform fees.',
                'url' => 'https://github.com/sponsors/SeroHK',
                'badge_text' => 'Monthly',
                'is_highlighted' => false,
                'is_affiliate' => false,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'section' => 'direct_support',
                'title' => 'Patreon Community',
                'subtitle' => 'Monthly membership with behind-the-scenes devlogs and early feature votes.',
                'url' => 'https://www.patreon.com/serohk',
                'badge_text' => 'Monthly',
                'is_highlighted' => false,
                'is_affiliate' => false,
                'sort_order' => 4,
                'is_active' => true,
            ],

            // Affiliate Tools & Recommended Stack
            [
                'section' => 'affiliate_tools',
                'title' => 'Render Cloud Hosting',
                'subtitle' => 'Where container-based Laravel + Vue apps deploy smoothly straight from GitHub.',
                'url' => 'https://render.com/?ref=hkai',
                'badge_text' => 'Cloud',
                'is_highlighted' => false,
                'is_affiliate' => true,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'section' => 'affiliate_tools',
                'title' => 'Neon Serverless Postgres',
                'subtitle' => 'Generous free-tier PostgreSQL database powering fast queries & branching.',
                'url' => 'https://neon.tech/?ref=hkai',
                'badge_text' => 'Database',
                'is_highlighted' => false,
                'is_affiliate' => true,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'section' => 'affiliate_tools',
                'title' => 'Groq Fast LLM Inference',
                'subtitle' => 'Ultra-low-latency API for structured JSON summarization and Simple Mode.',
                'url' => 'https://console.groq.com/',
                'badge_text' => 'AI API',
                'is_highlighted' => false,
                'is_affiliate' => true,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'section' => 'affiliate_tools',
                'title' => 'My Dev & Multimedia Desk Gear',
                'subtitle' => 'Curated keyboard, monitor light bar, and audio gear I use for coding & editing.',
                'url' => 'https://github.com/SeroHK',
                'badge_text' => 'Gear',
                'is_highlighted' => false,
                'is_affiliate' => true,
                'sort_order' => 4,
                'is_active' => true,
            ],

            // Socials
            [
                'section' => 'socials',
                'title' => 'GitHub @SeroHK',
                'subtitle' => 'Browse the HK.AI source code, open issues, and my other full-stack projects.',
                'url' => 'https://github.com/SeroHK',
                'badge_text' => 'Open Source',
                'is_highlighted' => false,
                'is_affiliate' => false,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'section' => 'socials',
                'title' => 'Portfolio & Interactive Projects',
                'subtitle' => 'Computer Science (Interactive Multimedia) showcase, web apps, and experiments.',
                'url' => 'https://github.com/SeroHK/hk-ai',
                'badge_text' => 'Portfolio',
                'is_highlighted' => false,
                'is_affiliate' => false,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'section' => 'socials',
                'title' => 'YouTube Channel',
                'subtitle' => 'Interactive multimedia demos, dev breakdowns, and AI tool walkthroughs.',
                'url' => 'https://www.youtube.com/@SeroHK',
                'badge_text' => 'Videos',
                'is_highlighted' => false,
                'is_affiliate' => false,
                'sort_order' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($links as $link) {
            SupportLink::query()->updateOrCreate(
                [
                    'section' => $link['section'],
                    'title' => $link['title'],
                ],
                $link
            );
        }
    }
}
