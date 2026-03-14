<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property mixed $id 13 occurrences
 * @property string|null $cached_stats 13 occurrences
 * @property \Illuminate\Support\Carbon|null $created_at 13 occurrences
 * @property string|null $education_info 13 occurrences
 * @property string|null $personal_info 13 occurrences
 * @property string|null $settings 13 occurrences
 * @property \Illuminate\Support\Carbon|null $updated_at 13 occurrences
 * @property string|null $user_id 13 occurrences
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile addHybridHas(\Illuminate\Database\Eloquent\Relations\Relation $relation, string $operator = '>=', string $count = 1, string $boolean = 'and', ?\Closure $callback = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile aggregate($function = null, $columns = [])
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile getConnection()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile insert(array $values)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile insertGetId(array $values, $sequence = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile newModelQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile newQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile query()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile raw($value = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile search(\MongoDB\Builder\Type\SearchOperatorInterface|array $operator, ?string $index = null, ?array $highlight = null, ?bool $concurrent = null, ?string $count = null, ?string $searchAfter = null, ?string $searchBefore = null, ?bool $scoreDetails = null, ?array $sort = null, ?bool $returnStoredSource = null, ?array $tracking = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile vectorSearch(string $index, string $path, array $queryVector, int $limit, bool $exact = false, \MongoDB\Builder\Type\QueryInterface|array $filter = [], ?int $numCandidates = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile whereCachedStats($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile whereCreatedAt($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile whereEducationInfo($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile whereId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile wherePersonalInfo($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile whereSettings($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile whereUpdatedAt($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Profile whereUserId($value)
 */
	class Profile extends \Eloquent {}
}

