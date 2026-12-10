<?php

namespace Tests\Unit;

use App\Models\Node;
use PHPUnit\Framework\TestCase;

class NodeTest extends TestCase
{
    public function test_youtube_id_is_extracted_from_common_urls(): void
    {
        foreach ([
            'https://www.youtube.com/watch?v=GVbzeoHKRmU',
            'https://youtu.be/GVbzeoHKRmU',
            'https://www.youtube.com/embed/GVbzeoHKRmU',
        ] as $url) {
            $this->assertSame('GVbzeoHKRmU', (new Node(['video_url' => $url]))->youtubeId());
        }
    }

    public function test_non_youtube_urls_are_ignored(): void
    {
        $this->assertNull((new Node(['video_url' => 'https://evil.example/watch?v=GVbzeoHKRmU']))->youtubeId());
        $this->assertNull((new Node)->youtubeId());
    }
}
