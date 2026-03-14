<?php

namespace App\Http\Controllers;

use App\DTOs\CreateLessonDTO;
use App\DTOs\UpdateLessonDTO;
use App\Http\Requests\CreateLessonRequest;
use App\Http\Requests\CreateModuleRequest;
use App\Http\Requests\UpdateLessonRequest;
use App\Http\Requests\UpdateModuleRequest;
use App\Http\Resources\CourseStructureResource;
use App\Http\Resources\LessonResource;
use App\Services\CourseGroupScopeService;
use App\Services\LearningService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

class LearningController extends Controller
{
    public function __construct(
        private readonly LearningService $learningService,
        private readonly CourseGroupScopeService $courseGroupScopeService,
    ) {}

    public function groupStructure(Request $request, string $groupId)
    {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->renderStructure($context['course_id'], $context['group_id']);
    }

    public function groupLesson(Request $request, string $groupId, string $lessonId)
    {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->renderLesson($context['course_id'], $lessonId, $context['group_id']);
    }

    public function groupCreateModule(CreateModuleRequest $request, string $groupId)
    {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->storeModule($context['course_id'], $request, $context['group_id']);
    }

    public function groupUpdateModule(UpdateModuleRequest $request, string $groupId, string $moduleId)
    {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->patchModule($context['course_id'], $moduleId, $request, $context['group_id']);
    }

    public function groupDeleteModule(Request $request, string $groupId, string $moduleId)
    {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->destroyModule($context['course_id'], $moduleId, $context['group_id']);
    }

    public function groupCreateLesson(CreateLessonRequest $request, string $groupId, string $moduleId)
    {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->storeLesson($context['course_id'], $moduleId, $request, $context['group_id']);
    }

    public function groupUpdateLesson(
        UpdateLessonRequest $request,
        string $groupId,
        string $moduleId,
        string $lessonId,
    ) {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->patchLesson($context['course_id'], $lessonId, $request, $context['group_id']);
    }

    public function groupDeleteLesson(Request $request, string $groupId, string $moduleId, string $lessonId)
    {
        $context = $this->resolveGroupContext($request, $groupId);
        if ($context instanceof JsonResponse) {
            return $context;
        }

        return $this->destroyLesson($context['course_id'], $lessonId, $context['group_id']);
    }

    private function renderStructure(string $courseId, string $groupId)
    {
        $content = $this->learningService->getCourseStructure($courseId, $groupId);

        if (!$content) {
            return response()->json(['message' => 'Course content not found'], 404);
        }

        return new CourseStructureResource($content);
    }

    private function renderLesson(string $courseId, string $lessonId, string $groupId)
    {
        $foundLesson = $this->learningService->getLesson($courseId, $lessonId, $groupId);

        if (!$foundLesson) {
            return response()->json(['message' => 'Lesson not found'], 404);
        }

        return new LessonResource($foundLesson);
    }

    private function storeModule(string $courseId, CreateModuleRequest $request, string $groupId)
    {
        $module = $this->learningService->createModule(
            $courseId,
            $request->validated()['title'],
            $groupId,
        );

        return response()->json($module, 201);
    }

    private function patchModule(
        string $courseId,
        string $moduleId,
        UpdateModuleRequest $request,
        string $groupId,
    ) {
        $module = $this->learningService->updateModule(
            $courseId,
            $moduleId,
            $request->validated()['title'],
            $groupId,
        );

        if (!$module) {
            return response()->json(['message' => 'Module not found'], 404);
        }

        return response()->json($module);
    }

    private function destroyModule(string $courseId, string $moduleId, string $groupId)
    {
        $deleted = $this->learningService->deleteModule($courseId, $moduleId, $groupId);

        if (!$deleted) {
            return response()->json(['message' => 'Module not found'], 404);
        }

        return response()->noContent();
    }

    private function storeLesson(
        string $courseId,
        string $moduleId,
        CreateLessonRequest $request,
        string $groupId,
    ) {
        $dto = CreateLessonDTO::fromArray($request->validated());

        $lesson = $this->learningService->createLesson(
            $courseId,
            $moduleId,
            $dto,
            $groupId,
        );

        if (!$lesson) {
            return response()->json(['message' => 'Lesson can not create'], 400);
        }

        return response()->json($lesson, 201);
    }

    private function patchLesson(
        string $courseId,
        string $lessonId,
        UpdateLessonRequest $request,
        string $groupId,
    ) {
        $updatedLesson = $this->learningService->updateLesson(
            $courseId,
            $lessonId,
            UpdateLessonDTO::fromArray($request->validated()),
            $groupId,
        );

        if (!$updatedLesson) {
            return response()->json(['message' => 'Lesson can not update'], 400);
        }

        return response()->json($updatedLesson);
    }

    private function destroyLesson(string $courseId, string $lessonId, string $groupId)
    {
        $deleted = $this->learningService->deleteLesson($courseId, $lessonId, $groupId);

        if (!$deleted) {
            return response()->json(['message' => 'Lesson not found'], 404);
        }

        return response()->noContent();
    }

    private function resolveGroupContext(Request $request, string $groupId): array|JsonResponse
    {
        $viewerRole = (string) ($request->attributes->get('role') ?? $request->attributes->get('user_role'));
        $jwtToken = $request->attributes->get('jwt_token');

        $resolvedContext = $this->courseGroupScopeService->resolveGroupContext(
            $groupId,
            is_string($jwtToken) ? $jwtToken : null,
            $viewerRole,
        );

        if ($resolvedContext === null) {
            return response()->json(['message' => 'Group not found'], 404);
        }

        return $resolvedContext;
    }
}
