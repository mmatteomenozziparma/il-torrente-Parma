<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Avatar con le iniziali generato in locale (SVG data URI): a differenza del
 * provider predefinito non invia i nomi dei redattori a ui-avatars.com.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $name = (string) Filament::getNameForDefaultAvatar($record);
        $initials = Str::upper(collect(preg_split('/\s+/u', trim($name)) ?: [])
            ->filter()->take(2)->map(fn (string $p) => mb_substr($p, 0, 1))->implode('')) ?: '?';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="#0b1220"/>'
            .'<text x="32" y="41" font-family="Arial, sans-serif" font-size="26" font-weight="700" fill="#ffd23f" text-anchor="middle">'
            .e($initials).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
