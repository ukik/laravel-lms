<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\CourseEnrollment;
use App\Models\OrganizationSubscription;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificateController extends Controller
{
    private function featureEnabled(int $organizationId): bool
    {
        $subscription = OrganizationSubscription::where('organization_id', $organizationId)
            ->whereIn('status', ['ACTIVE', 'CANCELLED'])->with(['plan', 'scheduledPlan'])->latest('id')->first();
        if (!$subscription || !$subscription->hasAccess()) return false;
        $plan = $subscription->scheduled_plan_id !== null && $subscription->change_effective_at !== null
            && $subscription->change_effective_at->lte(now()) ? $subscription->scheduledPlan : $subscription->plan;
        $features = $plan?->features ?? [];
        return is_array($features) && (($features['certificates'] ?? false) === true || in_array('certificates', $features, true));
    }

    public function verify(string $verificationCode)
    {
        $certificate = Certificate::where('verification_code', $verificationCode)->first();

        $valid = $certificate && ! $certificate->revoked_at;

        return response()->view('certificates.verify', compact('certificate', 'valid'), $valid ? 200 : 404);
    }

    public function mine(Request $request)
    {
        $org = $request->attributes->get('activeOrganization');
        $certificates = Certificate::where('organization_id', $org->id)
            ->where('user_id', $request->user()->id)->latest('issued_at')->get();
        return view('certificates.index', compact('certificates'));
    }

    public function issue(Request $request, int $course)
    {
        $org = $request->attributes->get('activeOrganization');
        abort_unless($this->featureEnabled($org->id), 403, 'Sertifikat tidak tersedia pada paket aktif.');
        $enrollment = CourseEnrollment::with(['course', 'user'])->where('organization_id', $org->id)
            ->where('course_id', $course)->where('user_id', $request->user()->id)
            ->where('status', 'COMPLETED')->firstOrFail();
        $certificate = Certificate::firstOrCreate(['course_enrollment_id' => $enrollment->id], [
            'organization_id' => $org->id, 'user_id' => $request->user()->id,
            'certificate_number' => 'LMS-'.now()->format('Y').'-'.Str::upper(Str::random(12)),
            'verification_code' => (string) Str::uuid(), 'student_name' => $enrollment->user->name,
            'course_title' => $enrollment->course->title, 'organization_name' => $org->name, 'issued_at' => now(),
        ]);
        return redirect()->route('web.certificates.index')->with('success', 'Sertifikat tersedia.');
    }

    public function download(Request $request, int $certificate)
    {
        $org = $request->attributes->get('activeOrganization');
        abort_unless($this->featureEnabled($org->id), 403, 'Sertifikat tidak tersedia pada paket aktif.');
        $item = Certificate::where('organization_id', $org->id)->where('user_id', $request->user()->id)
            ->whereNull('revoked_at')->findOrFail($certificate);
        $verificationUrl = route('web.certificates.verify', $item->verification_code);
        return Pdf::loadView('pdf.certificate', ['certificate' => $item, 'verificationUrl' => $verificationUrl])
            ->setPaper('a4', 'landscape')->download('certificate-'.$item->certificate_number.'.pdf');
    }
}
