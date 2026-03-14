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
 * @property mixed $id 3 occurrences
 * @property \Illuminate\Support\Carbon|null $created_at 3 occurrences
 * @property string|null $description 3 occurrences
 * @property int|null $duration_weeks 3 occurrences
 * @property string|null $exam_type 3 occurrences
 * @property string|null $group_ids 3 occurrences
 * @property string|null $modules 3 occurrences
 * @property string|null $subject 3 occurrences
 * @property string|null $title 3 occurrences
 * @property \Illuminate\Support\Carbon|null $updated_at 3 occurrences
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course addHybridHas(\Illuminate\Database\Eloquent\Relations\Relation $relation, string $operator = '>=', string $count = 1, string $boolean = 'and', ?\Closure $callback = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course aggregate($function = null, $columns = [])
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course getConnection()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course insert(array $values)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course insertGetId(array $values, $sequence = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course newModelQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course newQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course query()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course raw($value = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course search(\MongoDB\Builder\Type\SearchOperatorInterface|array $operator, ?string $index = null, ?array $highlight = null, ?bool $concurrent = null, ?string $count = null, ?string $searchAfter = null, ?string $searchBefore = null, ?bool $scoreDetails = null, ?array $sort = null, ?bool $returnStoredSource = null, ?array $tracking = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course vectorSearch(string $index, string $path, array $queryVector, int $limit, bool $exact = false, \MongoDB\Builder\Type\QueryInterface|array $filter = [], ?int $numCandidates = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereCreatedAt($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereDescription($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereDurationWeeks($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereExamType($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereGroupIds($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereModules($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereSubject($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereTitle($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Course whereUpdatedAt($value)
 */
	class Course extends \Eloquent {}
}

namespace App\Models{
/**
 * @property mixed $id 18 occurrences
 * @property string|null $completed_at 6 occurrences
 * @property string|null $course_id 18 occurrences
 * @property \Illuminate\Support\Carbon|null $created_at 18 occurrences
 * @property string|null $enrollment_date 18 occurrences
 * @property string|null $group_id 18 occurrences
 * @property string|null $payment_id 14 occurrences
 * @property int|null $progress 18 occurrences
 * @property string|null $status 18 occurrences
 * @property string|null $student_id 18 occurrences
 * @property \Illuminate\Support\Carbon|null $updated_at 18 occurrences
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment addHybridHas(\Illuminate\Database\Eloquent\Relations\Relation $relation, string $operator = '>=', string $count = 1, string $boolean = 'and', ?\Closure $callback = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment aggregate($function = null, $columns = [])
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment getConnection()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment insert(array $values)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment insertGetId(array $values, $sequence = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment newModelQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment newQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment query()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment raw($value = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment search(\MongoDB\Builder\Type\SearchOperatorInterface|array $operator, ?string $index = null, ?array $highlight = null, ?bool $concurrent = null, ?string $count = null, ?string $searchAfter = null, ?string $searchBefore = null, ?bool $scoreDetails = null, ?array $sort = null, ?bool $returnStoredSource = null, ?array $tracking = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment vectorSearch(string $index, string $path, array $queryVector, int $limit, bool $exact = false, \MongoDB\Builder\Type\QueryInterface|array $filter = [], ?int $numCandidates = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereCompletedAt($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereCourseId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereCreatedAt($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereEnrollmentDate($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereGroupId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment wherePaymentId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereProgress($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereStatus($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereStudentId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|CourseEnrollment whereUpdatedAt($value)
 */
	class CourseEnrollment extends \Eloquent {}
}

namespace App\Models{
/**
 * @property mixed $id 4 occurrences
 * @property string|null $course_id 4 occurrences
 * @property \Illuminate\Support\Carbon|null $created_at 4 occurrences
 * @property int|null $current_students 4 occurrences
 * @property string|null $end_date 4 occurrences
 * @property int|null $max_students 4 occurrences
 * @property string|null $name 4 occurrences
 * @property string|null $schedule 4 occurrences
 * @property string|null $start_date 4 occurrences
 * @property string|null $status 4 occurrences
 * @property string|null $teacher_id 4 occurrences
 * @property \Illuminate\Support\Carbon|null $updated_at 4 occurrences
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group addHybridHas(\Illuminate\Database\Eloquent\Relations\Relation $relation, string $operator = '>=', string $count = 1, string $boolean = 'and', ?\Closure $callback = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group aggregate($function = null, $columns = [])
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group getConnection()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group insert(array $values)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group insertGetId(array $values, $sequence = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group newModelQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group newQuery()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group query()
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group raw($value = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group search(\MongoDB\Builder\Type\SearchOperatorInterface|array $operator, ?string $index = null, ?array $highlight = null, ?bool $concurrent = null, ?string $count = null, ?string $searchAfter = null, ?string $searchBefore = null, ?bool $scoreDetails = null, ?array $sort = null, ?bool $returnStoredSource = null, ?array $tracking = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group vectorSearch(string $index, string $path, array $queryVector, int $limit, bool $exact = false, \MongoDB\Builder\Type\QueryInterface|array $filter = [], ?int $numCandidates = null)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereCourseId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereCreatedAt($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereCurrentStudents($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereEndDate($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereMaxStudents($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereName($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereSchedule($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereStartDate($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereStatus($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereTeacherId($value)
 * @method static \MongoDB\Laravel\Eloquent\Builder<static>|Group whereUpdatedAt($value)
 */
	class Group extends \Eloquent {}
}

