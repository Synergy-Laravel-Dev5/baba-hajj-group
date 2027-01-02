<?php

use App\Models\UserActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

if (!function_exists('logUserActivity')) {
    function logUserActivity($activityType, $details = null, $entityId = null, $entityType = null, $targetCompanyId = null)
    {
        try {
            $userId = null;
            $companyId = $targetCompanyId;
            $companyLoginId = null;
            $actorName = 'System';

            try {
                if (config()->has('auth.guards.company') && Auth::guard('company')->check()) {
                    $compLogin = Auth::guard('company')->user();
                    $companyLoginId = $compLogin->id;
                    $companyId = $compLogin->company_id;
                    $compName = $compLogin->company->company_name ?? ($compLogin->company->name ?? 'Company');
                    $actorName = "Company: {$compName} ({$compLogin->email})";
                }
            } catch (\Throwable $e) {}

            if (!$userId && Auth::guard('web')->check()) {
                $webUser = Auth::guard('web')->user();
                $userId = $webUser->id;
                if (!empty($webUser->company_id)) {
                    $companyId = $webUser->company_id;
                    $compName = $webUser->company->company_name ?? ($webUser->company->name ?? 'Company');
                    $actorName = "User: {$webUser->name} ({$compName})";
                } else {
                    $actorName = "Admin: {$webUser->name}";
                }
            }

            if (Schema::hasTable('user_activities')) {
                $data = [
                    'activity_type' => $activityType,
                    'details'       => $details,
                    'entity_id'     => $entityId,
                    'entity_type'   => $entityType,
                    'ip_address'    => request()->ip(),
                ];

                if (Schema::hasColumn('user_activities', 'user_id')) {
                    $data['user_id'] = $userId;
                }
                if (Schema::hasColumn('user_activities', 'company_id')) {
                    $data['company_id'] = $companyId;
                }
                if (Schema::hasColumn('user_activities', 'company_login_id')) {
                    $data['company_login_id'] = $companyLoginId;
                }
                if (Schema::hasColumn('user_activities', 'actor_name')) {
                    $data['actor_name'] = $actorName;
                }

                UserActivity::create($data);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to log user activity: ' . $e->getMessage());
        }
    }
}

if (!function_exists('isCompanyUser')) {
    function isCompanyUser()
    {
        try {
            if (config()->has('auth.guards.company') && Auth::guard('company')->check()) {
                return true;
            }
        } catch (\Throwable $e) {}

        if (Auth::guard('web')->check() && !empty(Auth::guard('web')->user()->company_id)) {
            return true;
        }
        return false;
    }
}

if (!function_exists('getAuthCompanyId')) {
    function getAuthCompanyId()
    {
        try {
            if (config()->has('auth.guards.company') && Auth::guard('company')->check()) {
                return Auth::guard('company')->user()->company_id;
            }
        } catch (\Throwable $e) {}

        if (Auth::guard('web')->check() && !empty(Auth::guard('web')->user()->company_id)) {
            return Auth::guard('web')->user()->company_id;
        }
        return null;
    }
}

if (!function_exists('getAuthCompany')) {
    function getAuthCompany()
    {
        try {
            if (config()->has('auth.guards.company') && Auth::guard('company')->check()) {
                return Auth::guard('company')->user()->company;
            }
        } catch (\Throwable $e) {}

        if (Auth::guard('web')->check() && !empty(Auth::guard('web')->user()->company_id)) {
            return Auth::guard('web')->user()->company;
        }
        return null;
    }
}

if (!function_exists('sendAppNotification')) {
    function sendAppNotification(
        string $title,
        string $message,
        ?string $link = null,
        string $type = 'info',
        string $icon = 'mdi-bell-ring-outline',
        bool $forAdmin = false,
        ?int $companyId = null,
        ?int $userId = null
    ) {
        try {
            if (class_exists(\App\Models\AppNotification::class) && Schema::hasTable('app_notifications')) {
                return \App\Models\AppNotification::create([
                    'user_id'    => $userId,
                    'company_id' => $companyId,
                    'for_admin'  => $forAdmin,
                    'title'      => $title,
                    'message'    => $message,
                    'type'       => $type,
                    'icon'       => $icon,
                    'link'       => $link,
                    'is_read'    => false,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to send app notification: ' . $e->getMessage());
        }
        return null;
    }
}

if (!function_exists('uploadFileToPublic')) {
    function uploadFileToPublic($file, string $subFolder = 'uploads'): ?string
    {
        if (!$file || !($file instanceof \Illuminate\Http\UploadedFile)) {
            return null;
        }

        $cleanSubFolder = trim(str_replace('\\', '/', $subFolder), '/');
        $targetDir = public_path('assets/uploads/' . $cleanSubFolder);

        if (!file_exists($targetDir)) {
            @mkdir($targetDir, 0777, true);
        }

        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $filename = time() . '_' . uniqid() . '.' . $extension;

        $file->move($targetDir, $filename);

        return 'assets/uploads/' . $cleanSubFolder . '/' . $filename;
    }
}

if (!function_exists('deletePublicFile')) {
    function deletePublicFile(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $cleanPath = trim(str_replace('\\', '/', $relativePath), '/');
        $filesToCheck = [
            public_path($cleanPath),
            public_path('assets/uploads/' . $cleanPath),
            public_path('storage/' . $cleanPath),
            storage_path('app/public/' . $cleanPath),
        ];
        foreach ($filesToCheck as $file) {
            if (file_exists($file) && !is_dir($file)) {
                @unlink($file);
            }
        }
    }
}

if (!function_exists('resolveFilePath')) {
    function resolveFilePath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $clean = trim(str_replace('\\', '/', $path), '/');

        if (file_exists(public_path($clean))) {
            return public_path($clean);
        }

        if (file_exists(public_path('assets/uploads/' . $clean))) {
            return public_path('assets/uploads/' . $clean);
        }

        if (file_exists(public_path('storage/' . $clean))) {
            return public_path('storage/' . $clean);
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($clean)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->path($clean);
        }

        return null;
    }
}

if (!function_exists('getMediaUrl')) {
    function getMediaUrl(?string $path, string $fallback = 'assets/images/no-image.png'): string
    {
        if (!$path) {
            return asset($fallback);
        }

        $clean = trim(str_replace('\\', '/', $path), '/');

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, 7);
        }

        if (file_exists(public_path($clean))) {
            return asset($clean);
        }

        if (str_starts_with($clean, 'assets/')) {
            return asset($clean);
        }

        if (str_starts_with($clean, 'uploads/')) {
            return asset('assets/' . $clean);
        }

        if (file_exists(public_path('assets/uploads/' . $clean))) {
            return asset('assets/uploads/' . $clean);
        }

        if (file_exists(public_path('storage/' . $clean))) {
            return asset('storage/' . $clean);
        }

        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        return asset('assets/uploads/' . $clean);
    }
}

if (!function_exists('formatDate')) {
    /**
     * Format a date into '26-October-2026' (d-F-Y) display format
     */
    function formatDate($date, $default = '—')
    {
        if (empty($date)) {
            return $default;
        }
        try {
            return \Carbon\Carbon::parse($date)->format('d-F-Y');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }
}

if (!function_exists('formatDateTime')) {
    /**
     * Format a date & time into '26-October-2026, 07:30 PM' display format
     */
    function formatDateTime($date, $default = '—')
    {
        if (empty($date)) {
            return $default;
        }
        try {
            return \Carbon\Carbon::parse($date)->format('d-F-Y, h:i A');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }
}

if (!function_exists('current_hijri_year')) {
    /**
     * Get dynamic Hijri Year (e.g. '1448H' or '1448')
     */
    function current_hijri_year($withSuffix = true, $date = null)
    {
        try {
            $timestamp = $date ? (is_numeric($date) ? (int)$date : strtotime($date)) : time();
            if (!$timestamp) {
                $timestamp = time();
            }

            $suffix = $withSuffix ? 'H' : '';

            // 1. Primary: PHP IntlDateFormatter with Islamic Umm al-Qura calendar (Official Saudi/Hajj standard)
            if (class_exists('\IntlDateFormatter')) {
                try {
                    $fmt = new \IntlDateFormatter(
                        'en_US@calendar=islamic-umalqura',
                        \IntlDateFormatter::FULL,
                        \IntlDateFormatter::NONE,
                        'Asia/Riyadh',
                        \IntlDateFormatter::TRADITIONAL,
                        'y'
                    );
                    $year = $fmt->format($timestamp);
                    if ($year && is_numeric($year)) {
                        return $year . $suffix;
                    }
                } catch (\Throwable $e) {}
            }

            // 2. High-accuracy mathematical calculation fallback (Gregorian to Hijri)
            $gYear  = (int)date('Y', $timestamp);
            $gMonth = (int)date('m', $timestamp);
            $gDay   = (int)date('d', $timestamp);

            if (function_exists('gregoriantojd')) {
                $jd = gregoriantojd($gMonth, $gDay, $gYear);
            } else {
                $a = (int)((14 - $gMonth) / 12);
                $y = $gYear + 4800 - $a;
                $m = $gMonth + 12 * $a - 3;
                $jd = $gDay + (int)((153 * $m + 2) / 5) + 365 * $y + (int)($y / 4) - (int)($y / 100) + (int)($y / 400) - 32045;
            }

            $l = $jd - 1948440 + 10632;
            $n = (int)(($l - 1) / 10631);
            $l = $l - 10631 * $n + 354;
            $j = ((int)((10985 - $l) / 5316)) * ((int)((50 * $l) / 17719)) + ((int)($l / 5670)) * ((int)((43 * $l) / 15238));
            $l = $l - ((int)((30 - $j) / 15)) * ((int)((17719 * $j) / 50)) - ((int)($j / 16)) * ((int)((15238 * $j) / 43)) + 29;
            $hYear = (int)(30 * $n + $j - 30);

            return $hYear . $suffix;
        } catch (\Throwable $e) {
            $year = (int)date('Y');
            $hYear = round(($year - 622) * (33 / 32));
            return $hYear . ($withSuffix ? 'H' : '');
        }
    }
}

if (!function_exists('hijri_year')) {
    /**
     * Alias for current_hijri_year
     */
    function hijri_year($withSuffix = true, $date = null)
    {
        return current_hijri_year($withSuffix, $date);
    }
}

if (!function_exists('current_hijri_date')) {
    /**
     * Get current or given date's full Hijri date string (e.g. '30 Jumada I 1448')
     */
    function current_hijri_date($date = null, $format = 'd MMMM y')
    {
        try {
            $timestamp = $date ? (is_numeric($date) ? (int)$date : strtotime($date)) : time();
            if (!$timestamp) {
                $timestamp = time();
            }

            if (class_exists('\IntlDateFormatter')) {
                try {
                    $fmt = new \IntlDateFormatter(
                        'en_US@calendar=islamic-umalqura',
                        \IntlDateFormatter::FULL,
                        \IntlDateFormatter::NONE,
                        'Asia/Riyadh',
                        \IntlDateFormatter::TRADITIONAL,
                        $format
                    );
                    $res = $fmt->format($timestamp);
                    if ($res) {
                        return $res;
                    }
                } catch (\Throwable $e) {}
            }

            return current_hijri_year(true, $timestamp);
        } catch (\Throwable $e) {
            return current_hijri_year(true, $date);
        }
    }
}

if (!function_exists('active_hajj_season')) {
    /**
     * Get the active HajjSeason model instance
     */
    function active_hajj_season(): ?\App\Models\HajjSeason
    {
        try {
            if (class_exists(\App\Models\HajjSeason::class) && Schema::hasTable('hajj_seasons')) {
                return \App\Models\HajjSeason::getActive();
            }
        } catch (\Throwable $e) {}
        return null;
    }
}

if (!function_exists('active_hajj_year')) {
    /**
     * Get the active Hajj Season Year (defaults to '2027', never 2026)
     */
    function active_hajj_year(): string
    {
        try {
            if (class_exists(\App\Models\HajjSeason::class)) {
                return \App\Models\HajjSeason::getActiveYear();
            }
        } catch (\Throwable $e) {}

        if (function_exists('session') && session()->has('dashboard_year') && (int)session('dashboard_year') !== 2026) {
            return (string) session('dashboard_year');
        }

        return '2027';
    }
}

if (!function_exists('active_hijri_year')) {
    /**
     * Get the active Hajj Season Hijri Year (e.g. '1448')
     */
    function active_hijri_year($withSuffix = false): string
    {
        try {
            if (class_exists(\App\Models\HajjSeason::class)) {
                return \App\Models\HajjSeason::getActiveHijriYear($withSuffix);
            }
        } catch (\Throwable $e) {}

        return (string) current_hijri_year($withSuffix);
    }
}

if (!function_exists('active_hajj_season_name')) {
    /**
     * Get the active Hajj Season display name (e.g. 'Hajj Season 2027 (1448H)')
     */
    function active_hajj_season_name(): string
    {
        try {
            if (class_exists(\App\Models\HajjSeason::class)) {
                return \App\Models\HajjSeason::getActiveSeasonName();
            }
        } catch (\Throwable $e) {}

        return 'Hajj Season 2027 (1448H)';
    }
}

if (!function_exists('person_thumb_url')) {
    /**
     * Return a lightweight cached thumbnail URL for a pilgrim photo (120x140 JPEG)
     * so report tables don't force browsers to download 100+ MB of full-size images.
     * Falls back safely to the original URL if GD fails or file is missing locally.
     */
    function person_thumb_url(?string $relativePath, int $maxW = 120, int $maxH = 140): ?string
    {
        if (empty($relativePath)) {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        $sourcePath = public_path($clean);
        if (!is_file($sourcePath)) {
            return null;
        }

        $dir = dirname($clean);
        $base = pathinfo($clean, PATHINFO_FILENAME);
        $thumbRel = ($dir && $dir !== '.' ? $dir . '/' : '') . 'thumbs/' . $base . '.jpg';
        $thumbPath = public_path($thumbRel);

        if (is_file($thumbPath) && filemtime($thumbPath) >= filemtime($sourcePath)) {
            return asset($thumbRel);
        }

        if (!extension_loaded('gd')) {
            return asset($clean);
        }

        try {
            $info = @getimagesize($sourcePath);
            if (!$info) {
                return asset($clean);
            }
            [$origW, $origH, $imgType] = $info;
            $src = match ($imgType) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
                IMAGETYPE_PNG  => @imagecreatefrompng($sourcePath),
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
                IMAGETYPE_GIF  => @imagecreatefromgif($sourcePath),
                default        => false,
            };
            if (!$src) {
                return asset($clean);
            }

            if ($imgType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($sourcePath);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if ($orientation === 3) {
                    $src = imagerotate($src, 180, 0);
                } elseif ($orientation === 6) {
                    $src = imagerotate($src, -90, 0);
                } elseif ($orientation === 8) {
                    $src = imagerotate($src, 90, 0);
                }
                $origW = imagesx($src);
                $origH = imagesy($src);
            }

            $scale = min($maxW / max(1, $origW), $maxH / max(1, $origH), 1.0);
            $newW = max(1, (int) round($origW * $scale));
            $newH = max(1, (int) round($origH * $scale));

            $dst = imagecreatetruecolor($newW, $newH);
            $white = imagecolorallocate($dst, 255, 255, 255);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

            $thumbDir = dirname($thumbPath);
            if (!is_dir($thumbDir)) {
                @mkdir($thumbDir, 0755, true);
            }
            @imagejpeg($dst, $thumbPath, 78);

            imagedestroy($src);
            imagedestroy($dst);

            return is_file($thumbPath) ? asset($thumbRel) : asset($clean);
        } catch (\Throwable $e) {
            return asset($clean);
        }
    }
}

