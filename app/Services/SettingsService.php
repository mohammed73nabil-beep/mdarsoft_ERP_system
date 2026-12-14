<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Setting;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;

class SettingsService
{
    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Retrieve a single setting value for a business and group.
     */
    public function get(int $businessId, string $group, string $key, mixed $default = null): mixed
    {
        $this->assertValidSegment($group, 'group');
        $this->assertValidSegment($key, 'key');

        $groupSettings = $this->getGroup($businessId, $group);

        if (! array_key_exists($key, $groupSettings)) {
            return $default;
        }

        return $groupSettings[$key];
    }

    /**
     * Set a single setting value for a business and group.
     */
    public function set(int $businessId, string $group, string $key, mixed $value): void
    {
        $this->assertBusinessExists($businessId);
        $this->assertValidSegment($group, 'group');
        $this->assertValidSegment($key, 'key');

        $encoded = $this->encodeValue($value);

        Setting::updateOrCreate(
            [
                'business_id' => $businessId,
                'group'       => $group,
                'key'         => $key,
            ],
            [
                'value' => $encoded,
            ]
        );

        $this->clearCache($businessId, $group);
    }

    /**
     * Retrieve all settings for a business and group (cached per business_id + group).
     *
     * @return array<string, mixed>
     */
    public function getGroup(int $businessId, string $group): array
    {
        $this->assertBusinessExists($businessId);
        $this->assertValidSegment($group, 'group');

        return Cache::remember(
            $this->cacheKey($businessId, $group),
            self::CACHE_TTL_SECONDS,
            function () use ($businessId, $group): array {
                $rows = Setting::query()
                    ->where('business_id', $businessId)
                    ->where('group', $group)
                    ->get(['key', 'value']);

                $result = [];
                foreach ($rows as $row) {
                    $result[$row->key] = $this->decodeValue($row->value);
                }

                return $result;
            }
        );
    }

    /**
     * Persist multiple settings for a business and group atomically inside a transaction.
     *
     * @param  array<string, mixed>  $values
     */
    public function setGroup(int $businessId, string $group, array $values): void
    {
        $this->assertBusinessExists($businessId);
        $this->assertValidSegment($group, 'group');

        DB::transaction(function () use ($businessId, $group, $values): void {
            foreach ($values as $key => $value) {
                if (! is_string($key)) {
                    throw new InvalidArgumentException('Setting key must be a string.');
                }
                $this->assertValidSegment($key, 'key');

                Setting::updateOrCreate(
                    [
                        'business_id' => $businessId,
                        'group'       => $group,
                        'key'         => $key,
                    ],
                    [
                        'value' => $this->encodeValue($value),
                    ]
                );
            }
        });

        $this->clearCache($businessId, $group);
    }

    /**
     * Delete a setting key for a business and group and invalidate cache.
     */
    public function forget(int $businessId, string $group, string $key): void
    {
        $this->assertBusinessExists($businessId);
        $this->assertValidSegment($group, 'group');
        $this->assertValidSegment($key, 'key');

        Setting::query()
            ->where('business_id', $businessId)
            ->where('group', $group)
            ->where('key', $key)
            ->delete();

        $this->clearCache($businessId, $group);
    }

    /**
     * Invalidate cached settings for a business (specific group or all groups).
     */
    public function clearCache(int $businessId, ?string $group = null): void
    {
        if ($group !== null) {
            Cache::forget($this->cacheKey($businessId, $group));
            return;
        }

        $groups = Setting::query()
            ->where('business_id', $businessId)
            ->distinct()
            ->pluck('group');

        foreach ($groups as $g) {
            Cache::forget($this->cacheKey($businessId, $g));
        }
    }

    private function cacheKey(int $businessId, string $group): string
    {
        return "settings:business:{$businessId}:group:{$group}";
    }

    private function assertBusinessExists(int $businessId): void
    {
        if ($businessId <= 0 || ! Business::query()->whereKey($businessId)->exists()) {
            throw (new ModelNotFoundException())->setModel(Business::class, [$businessId]);
        }
    }

    private function assertValidSegment(string $segment, string $name): void
    {
        if (trim($segment) === '') {
            throw new InvalidArgumentException("Setting {$name} cannot be empty.");
        }
    }

    private function encodeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('Setting value cannot be JSON encoded: ' . $e->getMessage(), 0, $e);
        }
    }

    private function decodeValue(?string $raw): mixed
    {
        if ($raw === null) {
            return null;
        }

        try {
            return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $raw;
        }
    }
}
