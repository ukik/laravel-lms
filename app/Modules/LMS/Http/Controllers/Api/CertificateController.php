<?php

namespace App\Modules\LMS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\CourseEnrollment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    public function issue(Request $request, int $courseId): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $enrollment = CourseEnrollment::with(['course', 'user'])
            ->where('organization_id', $organization->id)
            ->where('course_id', $courseId)
            ->where('user_id', $request->user()->id)
            ->where('status', 'COMPLETED')
            ->first();

        if (!$enrollment) {
            return response()->json([
                'success' => false,
                'message' => 'Complete the course before requesting a certificate.',
            ], 422);
        }

        $certificate = Certificate::firstOrCreate(
            ['course_enrollment_id' => $enrollment->id],
            [
                'organization_id' => $organization->id,
                'user_id' => $request->user()->id,
                'certificate_number' => 'LMS-' . now()->format('Y') . '-' . Str::upper(Str::random(12)),
                'verification_code' => (string) Str::uuid(),
                'student_name' => $enrollment->user->name,
                'course_title' => $enrollment->course->title,
                'organization_name' => $organization->name,
                'issued_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Certificate is available.',
            'data' => $certificate,
            'verification_url' => url('/api/certificates/verify/' . $certificate->verification_code),
        ], 201);
    }

    public function download(Request $request, int $certificateId)
    {
        $organization = $request->attributes->get('activeOrganization');
        $certificate = Certificate::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->whereNull('revoked_at')
            ->findOrFail($certificateId);

        $verificationUrl = url('/api/certificates/verify/' . $certificate->verification_code);

        return Pdf::loadView('lms.pdf.certificate', compact('certificate', 'verificationUrl'))
            ->setPaper('a4', 'landscape')
            ->download('certificate-' . $certificate->certificate_number . '.pdf');
    }

    public function mine(Request $request): JsonResponse
    {
        $organization = $request->attributes->get('activeOrganization');
        $data = Certificate::where('organization_id', $organization->id)
            ->where('user_id', $request->user()->id)
            ->latest('issued_at')
            ->get();

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function verify(string $verificationCode): JsonResponse
    {
        $certificate = Certificate::where('verification_code', $verificationCode)->first();

        if (!$certificate || $certificate->revoked_at) {
            return response()->json([
                'success' => true,
                'valid' => false,
                'message' => 'Certificate is invalid or has been revoked.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'valid' => true,
            'data' => [
                'certificate_number' => $certificate->certificate_number,
                'student_name' => $certificate->student_name,
                'course_title' => $certificate->course_title,
                'organization_name' => $certificate->organization_name,
                'issued_at' => $certificate->issued_at,
            ],
        ]);
    }
}
