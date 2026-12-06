<?php

namespace app\models;

class Taxonomy
{
    public const CONTENT_TYPES = [
        'standard' => 'Standard News Report',
        'breaking' => 'Breaking News',
        'developing' => 'Developing Story',
        'exclusive' => 'Exclusive Report',
        'interview' => 'Interview',
        'explainer' => 'Explainer',
        'analysis' => 'Analysis',
        'opinion' => 'Opinion',
        'editorial' => 'Editorial',
        'fact-check' => 'Fact-check',
        'photo' => 'Photo Report',
        'video' => 'Video Report',
        'sponsored' => 'Sponsored Content',
        'press-release' => 'Press Release / Contributed',
    ];

    public const BADGES = [
        'breaking' => ['label' => 'BREAKING', 'class' => 'bg-breaking text-white border-breaking'],
        'developing' => ['label' => 'DEVELOPING', 'class' => 'bg-[#9A5B00] text-white border-[#9A5B00]'],
        'exclusive' => ['label' => 'EXCLUSIVE', 'class' => 'bg-navy text-white border-navy'],
        'interview' => ['label' => 'INTERVIEW', 'class' => 'bg-white text-navy border-navy'],
        'explainer' => ['label' => 'EXPLAINER', 'class' => 'bg-white text-navy border-navy'],
        'analysis' => ['label' => 'ANALYSIS', 'class' => 'bg-white text-navy border-navy'],
        'opinion' => ['label' => 'OPINION', 'class' => 'bg-white text-navy border-navy'],
        'editorial' => ['label' => 'EDITORIAL', 'class' => 'bg-white text-navy border-navy'],
        'fact-check' => ['label' => 'FACT CHECK', 'class' => 'bg-white text-navy border-navy'],
        'photo' => ['label' => 'PHOTO REPORT', 'class' => 'bg-white text-navy border-navy'],
        'video' => ['label' => 'VIDEO', 'class' => 'bg-white text-navy border-navy'],
        'sponsored' => ['label' => 'SPONSORED', 'class' => 'bg-gold text-navy border-gold'],
        'press-release' => ['label' => 'PRESS RELEASE', 'class' => 'bg-white text-muted border-muted'],
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Submitted for Review',
        'approved' => 'Approved',
        'scheduled' => 'Scheduled',
        'published' => 'Published',
        'rejected' => 'Rejected',
        'unpublished' => 'Unpublished',
        'archived' => 'Archived',
    ];

    public const TRANSITIONS = [
        'draft' => ['submitted', 'published'],
        'submitted' => ['approved', 'rejected', 'draft'],
        'approved' => ['scheduled', 'published', 'draft'],
        'scheduled' => ['published', 'draft'],
        'published' => ['unpublished', 'archived'],
        'rejected' => ['draft', 'submitted', 'archived'],
        'unpublished' => ['draft', 'published', 'archived'],
        'archived' => ['draft'],
    ];

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public static function badge(?string $type): ?array
    {
        return self::BADGES[strtolower((string)$type)] ?? null;
    }

    public static function contentTypeLabel(?string $type): string
    {
        return self::CONTENT_TYPES[strtolower((string)$type)] ?? 'Standard News Report';
    }

    public static function statusLabel(?string $status): string
    {
        return self::STATUSES[strtolower((string)$status)] ?? 'Draft';
    }
}
