<?php

namespace App\Modules\LMS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentAttempt;
use App\Models\Course;
use App\Models\CourseEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssessmentController extends Controller
{
    private function course(Request $request, int $courseId): Course
    {
        return Course::where('organization_id', $request->attributes->get('activeOrganization')->id)->findOrFail($courseId);
    }

    private function assessment(Request $request, int $courseId, int $id): Assessment
    {
        return Assessment::where('course_id', $this->course($request, $courseId)->id)->findOrFail($id);
    }

    public function index(Request $request, int $course)
    {
        $model = $this->course($request, $course);
        $this->authorize('view', $model);
        $assessments = $model->assessments()->withCount(['questions', 'attempts'])->latest('id')->paginate(25)->withQueryString();
        return view('lms.assessments.index', compact('model', 'assessments'));
    }

    public function store(Request $request, int $course)
    {
        $model = $this->course($request, $course);
        $this->authorize('update', $model);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'type' => ['required', Rule::in(['QUIZ', 'EXAM'])],
            'status' => ['required', Rule::in(['DRAFT', 'PUBLISHED', 'ARCHIVED'])],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
        ]);
        $model->assessments()->create([...$data, 'organization_id' => $model->organization_id, 'created_by' => $request->user()->id]);
        return back()->with('success', 'Assessment created.');
    }

    public function update(Request $request, int $course, int $assessment)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('manage', $model);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string', 'max:10000'],
            'type' => [Rule::in(['QUIZ', 'EXAM'])], 'status' => [Rule::in(['DRAFT', 'PUBLISHED', 'ARCHIVED'])],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'], 'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'available_from' => ['nullable', 'date'], 'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
        ]);
        $model->update($data);
        return back()->with('success', 'Assessment updated.');
    }

    public function destroy(Request $request, int $course, int $assessment)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('manage', $model);
        abort_if($model->attempts()->exists(), 422, 'Assessment has attempts and cannot be deleted. Archive it instead.');
        $model->delete();
        return redirect()->route('web.assessments.index', $course)->with('success', 'Assessment deleted.');
    }

    public function questions(Request $request, int $course, int $assessment)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('view', $model);
        $questions = $model->questions;
        $locked = $model->attempts()->exists();
        $canManage = $request->user()->hasOrganizationPermission($model->organization_id, 'assessment.manage');
        return view('lms.assessments.questions', compact('model', 'questions', 'course', 'locked', 'canManage'));
    }

    public function storeQuestion(Request $request, int $course, int $assessment)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('manage', $model);
        abort_if($model->attempts()->exists(), 422, 'Questions are locked after an attempt starts.');
        $data = $request->validate([
            'question_text' => ['required', 'string', 'max:10000'],
            'question_type' => ['required', Rule::in(['SINGLE_CHOICE', 'MULTIPLE_CHOICE', 'TRUE_FALSE', 'SHORT_ANSWER', 'ESSAY'])],
            'options_text' => ['nullable', 'string', 'max:10000'],
            'correct_answer_text' => ['nullable', 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'points' => ['required', 'numeric', 'min:0.01', 'max:10000'],
            'position' => ['required', 'integer', 'min:0'],
        ]);
        $options = collect(preg_split('/\\r?\\n/', $data['options_text'] ?? ''))->filter()->values()->all();
        $correct = collect(preg_split('/\\r?\\n/', $data['correct_answer_text'] ?? ''))->filter()->values()->all();
        $model->questions()->create([
            'question_text' => $data['question_text'], 'question_type' => $data['question_type'],
            'options' => $options ?: null, 'correct_answer' => $correct ?: null,
            'explanation' => $data['explanation'] ?? null, 'points' => $data['points'], 'position' => $data['position'],
        ]);
        return back()->with('success', 'Question added.');
    }

    public function updateQuestion(Request $request, int $course, int $assessment, int $question)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('manage', $model);
        abort_if($model->attempts()->exists(), 422, 'Questions are locked after an attempt starts.');

        $data = $request->validate([
            'question_text' => ['required', 'string', 'max:10000'],
            'question_type' => ['required', Rule::in(['SINGLE_CHOICE', 'MULTIPLE_CHOICE', 'TRUE_FALSE', 'SHORT_ANSWER', 'ESSAY'])],
            'options_text' => ['nullable', 'string', 'max:10000'],
            'correct_answer_text' => ['nullable', 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'points' => ['required', 'numeric', 'min:0.01', 'max:10000'],
            'position' => ['required', 'integer', 'min:0'],
        ]);

        $options = collect(preg_split('/\\r?\\n/', $data['options_text'] ?? ''))->filter()->values()->all();
        $correct = collect(preg_split('/\\r?\\n/', $data['correct_answer_text'] ?? ''))->filter()->values()->all();

        $model->questions()->findOrFail($question)->update([
            'question_text' => $data['question_text'],
            'question_type' => $data['question_type'],
            'options' => $options ?: null,
            'correct_answer' => $correct ?: null,
            'explanation' => $data['explanation'] ?? null,
            'points' => $data['points'],
            'position' => $data['position'],
        ]);

        return back()->with('success', 'Question updated.');
    }

    public function destroyQuestion(Request $request, int $course, int $assessment, int $question)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('manage', $model);
        abort_if($model->attempts()->exists(), 422, 'Questions are locked after an attempt starts.');
        $model->questions()->findOrFail($question)->delete();
        return back()->with('success', 'Question deleted.');
    }

    public function available(Request $request)
    {
        $orgId = $request->attributes->get('activeOrganization')->id;
        $courseIds = CourseEnrollment::where('organization_id', $orgId)->where('user_id', $request->user()->id)->where('status', 'ACTIVE')->pluck('course_id');
        $assessments = Assessment::where('organization_id', $orgId)->whereIn('course_id', $courseIds)->where('status', 'PUBLISHED')
            ->where(fn ($q) => $q->whereNull('available_from')->orWhere('available_from', '<=', now()))
            ->where(fn ($q) => $q->whereNull('available_until')->orWhere('available_until', '>=', now()))
            ->with('course:id,title')->withCount('questions')->latest('id')->paginate(15)->withQueryString();
        return view('lms.assessments.available', compact('assessments'));
    }

    public function start(Request $request, int $assessment)
    {
        $orgId = $request->attributes->get('activeOrganization')->id;
        $enrolled = CourseEnrollment::where('organization_id', $orgId)->where('user_id', $request->user()->id)->where('status', 'ACTIVE')
            ->whereHas('course.assessments', fn ($q) => $q->where('assessments.id', $assessment))->exists();
        abort_unless($enrolled, 403);
        $data = DB::transaction(function () use ($request, $orgId, $assessment) {
            $model = Assessment::where('organization_id', $orgId)->where('status', 'PUBLISHED')->lockForUpdate()->findOrFail($assessment);
            abort_if(($model->available_from && now()->lt($model->available_from)) || ($model->available_until && now()->gt($model->available_until)), 403);
            $attempts = AssessmentAttempt::where('assessment_id', $model->id)->where('user_id', $request->user()->id);
            abort_if((clone $attempts)->where('status', 'IN_PROGRESS')->exists(), 409, 'An attempt is already in progress.');
            $count = (clone $attempts)->count();
            abort_if($count >= $model->max_attempts, 422, 'Maximum attempts reached.');
            $attempt = AssessmentAttempt::create([
                'assessment_id' => $model->id, 'organization_id' => $orgId, 'user_id' => $request->user()->id,
                'attempt_number' => $count + 1, 'status' => 'IN_PROGRESS', 'started_at' => now(),
                'max_score' => $model->questions()->sum('points'),
            ]);
            return [$model, $attempt, $model->questions];
        });
        return view('lms.assessments.attempt', ['model' => $data[0], 'attempt' => $data[1], 'questions' => $data[2]]);
    }

    public function submit(Request $request, int $assessment, int $attempt)
    {
        $orgId = $request->attributes->get('activeOrganization')->id;
        $data = $request->validate(['answers' => ['present', 'array'], 'answers.*' => ['nullable']]);
        $result = DB::transaction(function () use ($request, $orgId, $assessment, $attempt, $data) {
            $run = AssessmentAttempt::where('organization_id', $orgId)->where('assessment_id', $assessment)
                ->where('user_id', $request->user()->id)->where('status', 'IN_PROGRESS')->lockForUpdate()->findOrFail($attempt);
            $model = $run->assessment;
            abort_if($model->time_limit_minutes && now()->gt($run->started_at->copy()->addMinutes($model->time_limit_minutes)), 422, 'Time limit expired.');
            $questions = $model->questions()->get()->keyBy('id');
            abort_if(collect(array_keys($data['answers']))->diff($questions->keys())->isNotEmpty(), 422, 'Invalid question submitted.');
            $score = 0; $manual = false;
            foreach ($questions as $question) {
                $answer = $data['answers'][$question->id] ?? null;
                if (is_array($answer)) $answer = array_values(array_filter($answer, fn ($value) => !(is_string($value) && trim($value) === '')));
                $auto = in_array($question->question_type, ['SINGLE_CHOICE', 'MULTIPLE_CHOICE', 'TRUE_FALSE'], true);
                $normalize = fn ($value) => collect(is_array($value) ? $value : [$value])->filter(fn ($v) => !(is_string($v) && trim($v) === ''))->map(fn ($v) => is_string($v) ? mb_strtolower(trim($v)) : $v)->sort()->values()->all();
                $correct = $auto && $normalize($answer) === $normalize($question->correct_answer ?? []);
                $earned = $correct ? (float) $question->points : 0;
                if (!$auto) $manual = true; else $score += $earned;
                AssessmentAnswer::updateOrCreate(
                    ['assessment_attempt_id' => $run->id, 'assessment_question_id' => $question->id],
                    ['answer' => $answer, 'is_correct' => $auto ? $correct : null, 'earned_points' => $earned, 'graded_at' => $auto ? now() : null]
                );
            }
            $run->update(['status' => $manual ? 'SUBMITTED' : 'GRADED', 'submitted_at' => now(), 'score' => $score]);
            return $run;
        });
        return redirect()->route('web.assessments.result', [$assessment, $result->id])->with('success', 'Assessment submitted.');
    }

    public function result(Request $request, int $assessment, int $attempt)
    {
        $run = AssessmentAttempt::where('organization_id', $request->attributes->get('activeOrganization')->id)
            ->where('assessment_id', $assessment)->where('user_id', $request->user()->id)
            ->with('answers.question')->findOrFail($attempt);
        return view('lms.assessments.result', compact('run'));
    }

    public function attempts(Request $request, int $course, int $assessment)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('view', $model);
        $attempts = AssessmentAttempt::where('organization_id', $model->organization_id)->where('assessment_id', $model->id)
            ->whereIn('status', ['SUBMITTED', 'GRADED'])->with('user:id,name,email', 'answers.question')->latest('submitted_at')->paginate(20);
        return view('lms.assessments.attempts', compact('model', 'attempts', 'course'));
    }

    public function grade(Request $request, int $course, int $assessment, int $attempt)
    {
        $model = $this->assessment($request, $course, $assessment);
        $this->authorize('manage', $model);
        $data = $request->validate(['grades' => ['required', 'array', 'min:1'], 'grades.*.earned_points' => ['required', 'numeric', 'min:0'], 'grades.*.feedback' => ['nullable', 'string', 'max:5000']]);
        DB::transaction(function () use ($model, $attempt, $data, $request): void {
            $run = AssessmentAttempt::where('organization_id', $model->organization_id)
                ->where('assessment_id', $model->id)
                ->whereIn('status', ['SUBMITTED', 'GRADED'])
                ->lockForUpdate()
                ->findOrFail($attempt);

            $answers = $run->answers()->with('question')->lockForUpdate()->get();
            $manualAnswers = $answers->filter(fn ($answer) => !in_array(
                $answer->question->question_type,
                ['SINGLE_CHOICE', 'MULTIPLE_CHOICE', 'TRUE_FALSE'],
                true
            ))->keyBy('id');

            foreach ($data['grades'] as $answerId => $grade) {
                $answer = $manualAnswers->get($answerId);
                abort_unless($answer, 422, 'Only submitted manual-answer questions can be graded.');
                abort_if((float) $grade['earned_points'] > (float) $answer->question->points, 422, 'Earned points exceed question points.');
            }

            foreach ($data['grades'] as $answerId => $grade) {
                $manualAnswers->get($answerId)->update([
                    'earned_points' => $grade['earned_points'],
                    'feedback' => $grade['feedback'] ?? null,
                    'graded_at' => now(),
                    'graded_by' => $request->user()->id,
                ]);
            }

            $answers = $run->answers()->get();
            $run->update([
                'score' => $answers->sum('earned_points'),
                'status' => $answers->every(fn ($answer) => $answer->graded_at !== null) ? 'GRADED' : 'SUBMITTED',
            ]);
        });
        return back()->with('success', 'Grading saved.');
    }
}
