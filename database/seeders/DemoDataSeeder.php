<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentAttempt;
use App\Models\AssessmentQuestion;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Department;
use App\Models\GradeLevel;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Organization;
use App\Models\Role;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubscriptionPlan;
use App\Models\OrganizationSubscription;
use App\Models\TeacherAssignment;
use App\Models\User;
use Carbon\Carbon;
use Faker\Factory as FakerFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $faker = FakerFactory::create('id_ID');
        $faker->seed(20261218);

        DB::transaction(function () use ($faker) {
            $organization = Organization::firstOrCreate(
                ['slug' => 'demo-school'],
                [
                    'name' => 'Sekolah Demo LMS',
                    'email' => 'admin@demo-school.test',
                    'phone' => '+6281234567890',
                    'status' => 'ACTIVE',
                    'settings' => [],
                ]
            );

            $plan = SubscriptionPlan::updateOrCreate(
                ['slug' => 'demo-unlimited'],
                [
                    'name' => 'Demo Unlimited',
                    'description' => 'Local demo plan with access to all LMS MVP features.',
                    'price' => 0,
                    'currency' => 'IDR',
                    'billing_interval_days' => 3650,
                    'features' => [
                        'assessments' => true,
                        'attendance' => true,
                        'announcements' => true,
                        'reports' => true,
                        'video_streaming' => true,
                        'certificates' => true,
                    ],
                    'max_members' => 50,
                    'max_courses' => 10,
                    'is_active' => true,
                ]
            );

            OrganizationSubscription::firstOrCreate(
                ['organization_id' => $organization->id, 'status' => 'ACTIVE'],
                [
                    'subscription_plan_id' => $plan->id,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addDays(3650),
                ]
            );

            $roles = collect([
                'OWNER' => 'Owner',
                'ADMIN' => 'Administrator',
                'TEACHER' => 'Teacher',
                'STUDENT' => 'Student',
            ])->mapWithKeys(fn ($label, $name) => [
                $name => Role::firstOrCreate(
                    ['organization_id' => $organization->id, 'name' => $name],
                    ['label' => $label, 'is_system' => true]
                ),
            ]);

            $users = collect();

            $definitions = [
                ['role' => 'OWNER', 'email' => 'owner@demo-school.test'],
                ['role' => 'ADMIN', 'email' => 'admin@demo-school.test'],
            ];

            foreach (range(1, 5) as $number) {
                $definitions[] = [
                    'role' => 'TEACHER',
                    'email' => sprintf('teacher%02d@demo-school.test', $number),
                ];
            }

            foreach (range(1, 43) as $number) {
                $definitions[] = [
                    'role' => 'STUDENT',
                    'email' => sprintf('student%02d@demo-school.test', $number),
                ];
            }

            foreach ($definitions as $definition) {
                $user = User::updateOrCreate(
                    ['email' => $definition['email']],
                    [
                        'name' => $faker->name(),
                        'password' => Hash::make('password'),
                        'email_verified_at' => now(),
                    ]
                );

                $organization->members()->syncWithoutDetaching([
                    $user->id => [
                        'role_id' => $roles[$definition['role']]->id,
                        'role' => $definition['role'],
                        'status' => 'ACTIVE',
                        'joined_at' => now(),
                    ],
                ]);

                $users->put($definition['email'], $user);
            }

            $owner = $users->get('owner@demo-school.test');
            $admin = $users->get('admin@demo-school.test');
            $teachers = $users->filter(fn ($user, $email) => str_starts_with($email, 'teacher'));
            $students = $users->filter(fn ($user, $email) => str_starts_with($email, 'student'));

            $academicYear = AcademicYear::firstOrCreate(
                ['organization_id' => $organization->id, 'name' => '2026/2027'],
                [
                    'start_date' => '2026-07-01',
                    'end_date' => '2027-06-30',
                    'status' => 'ACTIVE',
                    'is_current' => true,
                ]
            );

            $term = AcademicTerm::firstOrCreate(
                ['academic_year_id' => $academicYear->id, 'sequence' => 1],
                [
                    'name' => 'Semester 1',
                    'start_date' => '2026-07-01',
                    'end_date' => '2026-12-31',
                    'status' => 'ACTIVE',
                ]
            );

            $department = Department::firstOrCreate(
                ['organization_id' => $organization->id, 'code' => 'TIK'],
                ['name' => 'Teknologi Informasi', 'description' => 'Departemen teknologi informasi', 'status' => 'ACTIVE']
            );

            $gradeLevel = GradeLevel::firstOrCreate(
                ['organization_id' => $organization->id, 'code' => 'X'],
                ['name' => 'Kelas X', 'sequence' => 10, 'status' => 'ACTIVE']
            );

            $classroom = Classroom::firstOrCreate(
                ['organization_id' => $organization->id, 'code' => 'X-DEMO'],
                ['grade_level_id' => $gradeLevel->id, 'name' => 'X Demo', 'capacity' => 60, 'status' => 'ACTIVE']
            );

            $subjects = collect();
            foreach ([
                ['code' => 'MAT', 'name' => 'Matematika'],
                ['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam'],
                ['code' => 'TIK', 'name' => 'Teknologi Informasi'],
                ['code' => 'ENG', 'name' => 'Bahasa Inggris'],
                ['code' => 'IND', 'name' => 'Bahasa Indonesia'],
            ] as $subjectData) {
                $subjects->push(Subject::firstOrCreate(
                    ['organization_id' => $organization->id, 'code' => $subjectData['code']],
                    [
                        'department_id' => $department->id,
                        'name' => $subjectData['name'],
                        'description' => 'Mata pelajaran ' . $subjectData['name'],
                        'status' => 'ACTIVE',
                    ]
                ));
            }

            foreach ($teachers->values() as $index => $teacher) {
                $subject = $subjects[$index];

                TeacherAssignment::firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'academic_year_id' => $academicYear->id,
                        'academic_term_id' => $term->id,
                        'teacher_id' => $teacher->id,
                        'subject_id' => $subject->id,
                        'classroom_id' => $classroom->id,
                    ],
                    ['status' => 'ACTIVE']
                );
            }

            foreach ($students as $student) {
                StudentEnrollment::firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'academic_year_id' => $academicYear->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'classroom_id' => $classroom->id,
                        'enrolled_at' => '2026-07-01',
                        'status' => 'ACTIVE',
                    ]
                );
            }

            $courses = collect();

            foreach ($teachers->values() as $teacherIndex => $teacher) {
                foreach (range(1, 2) as $courseNumber) {
                    $courseSlug = sprintf('materi-%02d-%02d', $teacherIndex + 1, $courseNumber);

                    $course = Course::firstOrCreate(
                        ['organization_id' => $organization->id, 'slug' => $courseSlug],
                        [
                            'title' => $faker->sentence(4),
                            'description' => $faker->paragraph(),
                            'visibility' => 'PUBLIC',
                            'status' => 'PUBLISHED',
                            'price' => 0,
                            'currency' => 'IDR',
                            'created_by' => $teacher->id,
                            'teacher_assignment_id' => TeacherAssignment::where('organization_id', $organization->id)->where('teacher_id', $teacher->id)->where('status', 'ACTIVE')->value('id'),
                        ]
                    );

                    $course->update([
                        'teacher_assignment_id' => TeacherAssignment::where('organization_id', $organization->id)
                            ->where('teacher_id', $teacher->id)
                            ->where('subject_id', $subjects[$teacherIndex]->id)
                            ->where('classroom_id', $classroom->id)
                            ->where('status', 'ACTIVE')
                            ->value('id'),
                    ]);

                    $courses->push($course);

                    $lessons = collect();
                    foreach (range(1, 5) as $position) {
                        $lessons->push(Lesson::firstOrCreate(
                            ['course_id' => $course->id, 'slug' => 'materi-' . $position],
                            [
                                'title' => 'Materi ' . $position . ': ' . $faker->sentence(3),
                                'type' => 'TEXT',
                                'content' => ['body' => $faker->paragraphs(2, true)],
                                'duration_seconds' => $faker->numberBetween(300, 1800),
                                'position' => $position,
                                'is_preview' => $position === 1,
                                'status' => 'PUBLISHED',
                            ]
                        ));
                    }

                    $assessment = Assessment::firstOrCreate(
                        ['organization_id' => $organization->id, 'course_id' => $course->id, 'title' => 'Kuis ' . $courseSlug],
                        [
                            'description' => 'Kuis latihan untuk ' . $course->title,
                            'type' => 'QUIZ',
                            'status' => 'PUBLISHED',
                            'time_limit_minutes' => 30,
                            'max_attempts' => 3,
                            'available_from' => now()->subDays(30),
                            'available_until' => now()->addDays(30),
                            'created_by' => $teacher->id,
                        ]
                    );

                    foreach (range(1, 5) as $position) {
                        AssessmentQuestion::firstOrCreate(
                            ['assessment_id' => $assessment->id, 'position' => $position],
                            [
                                'question_text' => 'Pertanyaan ' . $position . ': ' . $faker->sentence(8),
                                'question_type' => 'SINGLE_CHOICE',
                                'options' => [
                                    ['value' => 'A', 'label' => 'Pilihan A'],
                                    ['value' => 'B', 'label' => 'Pilihan B'],
                                    ['value' => 'C', 'label' => 'Pilihan C'],
                                    ['value' => 'D', 'label' => 'Pilihan D'],
                                ],
                                'correct_answer' => ['A'],
                                'explanation' => $faker->sentence(),
                                'points' => 10,
                            ]
                        );
                    }

                    Assignment::firstOrCreate(
                        ['organization_id' => $organization->id, 'course_id' => $course->id, 'title' => 'Tugas ' . $courseSlug],
                        [
                            'created_by' => $teacher->id,
                            'instructions' => $faker->paragraphs(2, true),
                            'due_at' => now()->addDays(30),
                            'max_score' => 100,
                            'status' => 'PUBLISHED',
                        ]
                    );

                    $course->setRelation('demo_lessons', $lessons);
                    $course->setRelation('demo_assessment', $assessment);
                }
            }

            $assignments = Assignment::where('organization_id', $organization->id)->get()->keyBy('course_id');
            $assessments = Assessment::where('organization_id', $organization->id)->get()->keyBy('course_id');

            $attendanceSessions = collect();
            foreach (range(1, 8) as $day) {
                $date = Carbon::today()->subDays($day - 1);
                $attendanceSessions->push(AttendanceSession::firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'classroom_id' => $classroom->id,
                        'title' => 'Presensi Demo ' . $day,
                        'attendance_date' => $date->toDateString(),
                    ],
                    [
                        'academic_year_id' => $academicYear->id,
                        'created_by' => $teachers->values()->get(($day - 1) % $teachers->count())->id,
                    ]
                ));
            }

            $announcements = collect();
            foreach ([$owner, $admin] as $creatorIndex => $creator) {
                foreach (range(1, 10) as $number) {
                    $announcements->push(Announcement::firstOrCreate(
                        [
                            'organization_id' => $organization->id,
                            'title' => sprintf('Pengumuman Demo %02d-%02d', $creatorIndex + 1, $number),
                        ],
                        [
                            'created_by' => $creator->id,
                            'classroom_id' => null,
                            'body' => $faker->paragraphs(2, true),
                            'audience' => 'ALL',
                            'status' => 'PUBLISHED',
                            'published_at' => now()->subDays($number),
                            'expires_at' => now()->addDays(60),
                        ]
                    ));
                }
            }

            foreach ($students->values() as $studentIndex => $student) {
                $selectedCourses = $courses->slice(($studentIndex * 2) % $courses->count(), 2);

                if ($selectedCourses->count() < 2) {
                    $selectedCourses = $selectedCourses->merge($courses->take(2 - $selectedCourses->count()));
                }

                foreach ($selectedCourses as $course) {
                    $enrollment = CourseEnrollment::firstOrCreate(
                        ['course_id' => $course->id, 'user_id' => $student->id],
                        [
                            'organization_id' => $organization->id,
                            'status' => 'ACTIVE',
                            'enrolled_at' => now()->subDays($faker->numberBetween(10, 60)),
                        ]
                    );

                    $lessons = $course->lessons()->orderBy('position')->get();
                    foreach ($lessons as $lesson) {
                        LessonProgress::firstOrCreate(
                            ['course_enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id],
                            [
                                'last_position_seconds' => $lesson->duration_seconds,
                                'completed_at' => now()->subDays($faker->numberBetween(1, 20)),
                            ]
                        );
                    }

                    $assessment = $assessments->get($course->id);
                    $attempt = AssessmentAttempt::firstOrCreate(
                        [
                            'assessment_id' => $assessment->id,
                            'user_id' => $student->id,
                            'attempt_number' => 1,
                        ],
                        [
                            'organization_id' => $organization->id,
                            'status' => 'GRADED',
                            'started_at' => now()->subDays(5),
                            'submitted_at' => now()->subDays(5)->addMinutes(20),
                            'score' => 50,
                            'max_score' => 50,
                        ]
                    );

                    foreach ($assessment->questions as $question) {
                        AssessmentAnswer::firstOrCreate(
                            [
                                'assessment_attempt_id' => $attempt->id,
                                'assessment_question_id' => $question->id,
                            ],
                            [
                                'answer' => ['A'],
                                'is_correct' => true,
                                'earned_points' => $question->points,
                                'graded_at' => now()->subDays(5),
                            ]
                        );
                    }

                    $assignment = $assignments->get($course->id);
                    AssignmentSubmission::firstOrCreate(
                        ['assignment_id' => $assignment->id, 'user_id' => $student->id],
                        [
                            'organization_id' => $organization->id,
                            'content' => $faker->paragraphs(2, true),
                            'status' => 'GRADED',
                            'submitted_at' => now()->subDays(4),
                            'score' => $faker->numberBetween(75, 100),
                            'feedback' => 'Pekerjaan bagus. Terus tingkatkan hasil belajar.',
                            'graded_by' => $course->created_by,
                            'graded_at' => now()->subDays(3),
                        ]
                    );
                }

                foreach ($attendanceSessions as $session) {
                    AttendanceRecord::firstOrCreate(
                        ['attendance_session_id' => $session->id, 'student_id' => $student->id],
                        [
                            'status' => $faker->randomElement(['PRESENT', 'PRESENT', 'PRESENT', 'LATE', 'ABSENT', 'EXCUSED']),
                            'note' => null,
                            'marked_by' => $session->created_by,
                        ]
                    );
                }

                foreach ($announcements->slice(($studentIndex * 5) % $announcements->count(), 5) as $announcement) {
                    AnnouncementRead::firstOrCreate(
                        ['announcement_id' => $announcement->id, 'user_id' => $student->id],
                        ['read_at' => now()->subDays($faker->numberBetween(0, 10))]
                    );
                }
            }

            $this->command?->info('Demo LMS seeded: 50 users (1 owner, 1 admin, 5 teachers, 43 students).');
            $this->command?->info('Each student receives approximately 39 learning and school activity records; teachers and admins own demo content.');
            $this->command?->info('Demo login password for all users: password');
        });
    }
}
