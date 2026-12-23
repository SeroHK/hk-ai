<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Multi-Source AI News Feeds
    |--------------------------------------------------------------------------
    | Grouped across official labs, gaming (keyword-filtered), podcasts
    | (YouTube Atom & RSS), and industry tech journalism.
    */
    'sources' => [
        // Official AI Labs
        [
            'name' => 'OpenAI Blog',
            'type' => 'official',
            'url' => 'https://openai.com/news/rss.xml',
            'default_category' => 'Official Statements',
        ],
        [
            'name' => 'Google DeepMind Blog',
            'type' => 'official',
            'url' => 'https://deepmind.google/blog/rss.xml',
            'default_category' => 'Research & Breakthroughs',
        ],
        [
            'name' => 'Hugging Face Blog',
            'type' => 'official',
            'url' => 'https://huggingface.co/blog/feed.xml',
            'default_category' => 'Tools & Dev',
        ],
        [
            'name' => 'NVIDIA Blog',
            'type' => 'official',
            'url' => 'https://blogs.nvidia.com/feed/',
            'default_category' => 'Official Statements',
        ],

        // Gaming & Interactive (filtered by AI/gaming keywords below)
        [
            'name' => 'PC Gamer',
            'type' => 'gaming',
            'url' => 'https://www.pcgamer.com/rss/',
            'default_category' => 'Gaming & Interactive',
            'require_keyword_match' => true,
        ],
        [
            'name' => 'IGN',
            'type' => 'gaming',
            'url' => 'https://feeds.feedburner.com/ign/all',
            'default_category' => 'Gaming & Interactive',
            'require_keyword_match' => true,
        ],
        [
            'name' => 'Kotaku',
            'type' => 'gaming',
            'url' => 'https://kotaku.com/rss',
            'default_category' => 'Gaming & Interactive',
            'require_keyword_match' => true,
        ],

        // Podcasts & Discussions (YouTube Channel Atom Feeds + RSS)
        [
            'name' => 'Dwarkesh Patel',
            'type' => 'podcast',
            'url' => 'https://www.youtube.com/feeds/videos.xml?channel_id=UCXl4i9dYBrFOabk0xGmbkRA',
            'default_category' => 'Podcasts & Discussions',
        ],
        [
            'name' => 'No Priors Podcast',
            'type' => 'podcast',
            'url' => 'https://www.youtube.com/feeds/videos.xml?channel_id=UCSI7h9HYsY0RPd6l4-2-L7A',
            'default_category' => 'Podcasts & Discussions',
        ],
        [
            'name' => 'Lex Fridman Podcast',
            'type' => 'podcast',
            'url' => 'https://www.youtube.com/feeds/videos.xml?channel_id=UCSHZKyawb77ixDdsGog4iWA',
            'default_category' => 'Podcasts & Discussions',
        ],
        [
            'name' => 'Last Week in AI',
            'type' => 'podcast',
            'url' => 'https://www.lastweekin.ai/feed',
            'default_category' => 'Podcasts & Discussions',
        ],

        // Industry Tech Journalism
        [
            'name' => 'The Verge AI',
            'type' => 'industry',
            'url' => 'https://www.theverge.com/rss/ai-artificial-intelligence/index.xml',
            'default_category' => 'Tools & Dev',
        ],
        [
            'name' => 'Ars Technica AI',
            'type' => 'industry',
            'url' => 'https://feeds.arstechnica.com/arstechnica/technology-lab',
            'default_category' => 'Research & Breakthroughs',
        ],
        [
            'name' => 'TechCrunch AI',
            'type' => 'industry',
            'url' => 'https://techcrunch.com/category/artificial-intelligence/feed/',
            'default_category' => 'Tools & Dev',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Gaming AI Keyword Filter
    |--------------------------------------------------------------------------
    | Word-boundary matched (case-insensitive) for general gaming RSS feeds
    | so non-AI gaming news is skipped before calling the LLM.
    */
    'gaming_keywords' => [
        'AI',
        'artificial intelligence',
        'DLSS',
        'NPC',
        'procedural',
        'generative',
        'Unity',
        'Unreal',
        'frame generation',
        'neural rendering',
        'machine learning',
        'FSR',
        'XeSS',
    ],
];
