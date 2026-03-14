<?php

namespace App\Services;

use App\DTOs\ProfileDTO;
use App\Events\UserDeletionInitiated;
use App\Models\Profile;
use Exception;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Illuminate\Support\Facades\Cache;

class ProfileService
{
    private const array FIELDS = ['personal_info', 'education_info', 'settings', 'cached_stats'];

    public function getProfile(string $userId): ProfileDTO
    {
        $cacheKey = 'profile:' . $userId;

        try {
            if (Cache::has($cacheKey)) {
                $profileData = Cache::get($cacheKey);
                return ProfileDTO::fromArray($profileData);
            }
        } catch (Exception $e) {
            Log::warning("Cache error for user $userId: " . $e->getMessage());
        }

        $profile = Profile::findOrCreateByUserId($userId);
        $profileData = $profile->toArray();

        try {
            Cache::put($cacheKey, $profileData, config('cache.stores.redis.ttl'));
        } catch (Exception $e) {
            Log::warning("Failed to cache profile for user $userId: " . $e->getMessage());
        }

        return ProfileDTO::fromArray($profileData);
    }

    public function getSettings(string $userId): array
    {
        $profile = $this->getProfile($userId);
        return $profile->settings;
    }

    public function getGroups(string $userId): array
    {
        $profile = $this->getProfile($userId);
        return $profile->educationInfo['groups'];
    }

    public function getExamGoals(string $userId): array
    {
        $profile = $this->getProfile($userId);
        return $profile->educationInfo['exam_goals'];
    }

    public function update(string $userId, string $field, array $data): Profile
    {
        if (!in_array($field, self::FIELDS)) {
            throw new InvalidArgumentException("Invalid field: $field");
        }

        $profile = Profile::findOrCreateByUserId($userId);

        $profile->update([
            $field => array_merge($profile->{$field} ?? [], $data)
        ]);

        $this->invalidateCache($userId);

        return $profile;
    }

    public function delete(string $userId): void
    {
        $profile = Profile::findOrCreateByUserId($userId);
        $this->invalidateCache($userId);
        $profile->delete();

        event(new UserDeletionInitiated($userId));
    }

    private function invalidateCache(string $userId): void
    {
        try {
            Cache::forget('profile:' . $userId);
        } catch (Exception $e) {
            Log::warning("Failed to invalidate cache for user $userId: " . $e->getMessage());
        }
    }
}
