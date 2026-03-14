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
 * @property mixed $id 1 occurrences
 * @property string|null $course_id 1 occurrences
 * @property \Illuminate\Support\Carbon|null $created_at 1 occurrences
 * @property string|null $modules 1 occurrences
 * @property \Illuminate\Support\Carbon|null $updated_at 1 occurrences
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent addHybridHas(\Illuminate\Database\Eloquent\Relations\Relation $relation, string $operator = '>=', string $count = 1, string $boolean = 'and', ?\Closure $callback = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent aggregate($function = null, $columns = [])
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent getConnection()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent insert(array $values)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent insertGetId(array $values, $sequence = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent newModelQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent newQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent query()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent raw($value = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent search(\MongoDB\Builder\Type\SearchOperatorInterface|array $operator, ?string $index = null, ?array $highlight = null, ?bool $concurrent = null, ?string $count = null, ?string $searchAfter = null, ?string $searchBefore = null, ?bool $scoreDetails = null, ?array $sort = null, ?bool $returnStoredSource = null, ?array $tracking = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent vectorSearch(string $index, string $path, array $queryVector, int $limit, bool $exact = false, \MongoDB\Builder\Type\QueryInterface|array $filter = [], ?int $numCandidates = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent whereCourseId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent whereCreatedAt($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent whereId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent whereModules($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseContent whereUpdatedAt($value)
 */
	class CourseContent extends \Eloquent {}
}

