# Web Blade – API MVP Parity

Branch: `monolit`

Dokumen ini menjadi checklist cakupan Web terhadap fitur MVP yang sudah tersedia di API. Web memakai session, Blade, Materialize CSS, dan jQuery; API JSON tetap dipertahankan sebagai sumber kontrak bisnis.

## Feature mapping

| Area MVP | API capability | Web counterpart |
|---|---|---|
| Authentication | Register, login, password reset, current user, logout | `Web/AuthController`, auth views, session user in layout/dashboard, logout |
| Organization | List, create, detail, members, add member | `Web/OrganizationController`, organization index/detail; `Web/AccessController` for members |
| Roles & permissions | Permission catalog, role CRUD, member role assignment | `Web/AccessController`, role and member DataTables/forms |
| Academic year & term | Year list/detail/CRUD, term list/create/update/delete | `Web/AcademicController`, year master DataTable and year detail/term DataTable |
| School structure | Department, grade level, classroom, subject CRUD | `Web/SchoolStructureController`, master DataTable and forms |
| School roster | Teacher assignments, student enrollments, student-guardian CRUD | `Web/SchoolRosterController`, master DataTables and forms |
| Courses & lessons | Course CRUD, lesson list/create/update/delete | `Web/CourseController`, `Web/LessonController`, course master/detail views |
| Assessments | Assessment CRUD, question CRUD, availability, attempts, submit, grading, results | `Web/AssessmentController`, authoring and learner views |
| Assignments | Assignment CRUD, availability, submissions, grading | `Web/AssignmentController`, authoring, submission and grading views |
| Attendance | Session list/create/detail, mark records, learner history | `Web/AttendanceController`, session CRUD and marking views |
| Announcements | CRUD, audience/classroom targeting, inbox and read status | `Web/AnnouncementController`, DataTable, create/edit forms and inbox |
| Reports & activity | Overview/course/attendance/student reports; activity log filters | `Web/ReportController`, `Web/ActivityLogController`, read-only report/log views |
| Student learning | Catalog, free enrollment, paid course purchase, my courses, lesson detail/progress, course ratings and reviews | `Web/StudentLearningController`, catalog and learning views |
| Bookmarks | List, add, and remove course/lesson bookmarks with organization and student ownership checks | `Web/BookmarkController`, personal bookmarks page, catalog and lesson controls |
| Social network | Account-level friendships, requests, blocks, and privacy settings (Web MVP) | `Web/FriendController`, global user-level routes, Materialize people/friends/requests/profile/settings views; no API changes |
| Parent learning | Children, child attendance and learning summaries | `Web/ParentLearningController`, parent views |
| Attachments & video | Lesson/submission uploads, scoped download/delete, video upload/playback | `Web/CourseAssetController`, course/assignment views; signed stream endpoint is shared |
| Certificates | Issue, personal list, PDF download, public verification | `Web/CertificateController`, certificate list, PDF and public verification page |
| Billing & payments | Plans, subscription, orders, invoices, checkout, Midtrans/manual payment, review, refunds, bank settings | `Web/BillingController`, billing, manual payment, review and reconciliation views |

## Social network scope

- Friendships are global to user accounts and are independent of organization membership or classroom enrollment.
- Discovery respects each account's `is_discoverable` setting; friend requests additionally respect `allow_friend_requests`.
- Blocks are directional and prevent discovery, requests, profile access, and continued friendship between the two accounts.
- Friend request and acceptance notifications use account-wide database notifications (no `organization_id` key). The notification inbox is available without an active organization and, when one is selected, also includes that organization's learning notifications.
- This is a Web-only social MVP; no API endpoints or course/organization permissions were changed.

## Subscription feature enforcement

Web routes now use `subscription.web.feature` for the same feature groups gated by API: `assessments`, `attendance`, `announcements`, `reports`, `video_streaming`, and `certificates`. Assignment routes intentionally do not add a feature gate because the corresponding API routes do not use one. The middleware respects scheduled plan changes and redirects to the billing page when access is unavailable.

## API-only transport endpoints

- `/health` remains an API health endpoint.
- Midtrans notification remains API-only because it is a server-to-server webhook; browser redirects never mark an order paid.
- The signed video stream endpoint remains shared by Web playback and performs server-side membership, subscription, plan-feature, enrollment/preview, and file checks.
- `/me` is represented by the authenticated session user in the Web layout and dashboard; it is not a separate editable profile feature.

## Verification status

- Static route/controller/view mapping has been reviewed and missing Web detail flows for organizations, academic years, and public certificate verification were added.
- Role, announcement, and academic-year master lists use DataTables; academic terms have a DataTable on the detail page.
- Manual-payment approval retry and Midtrans refund retry are exposed in the Web UI.
- Runtime verification is still required: PHP lint, `php artisan route:list`, migrations/seeding, role-by-role browser flows, upload/download/stream checks, payment sandbox/webhook checks, and regression tests. Do not treat this document as evidence that runtime tests passed.

## Additional parity corrections

- Teacher roster updates now verify both the existing enrollment scope and the requested target scope, matching the API's teacher assignment boundary.
- Course create/edit forms use organization-scoped active teacher assignments rather than asking users to type an assignment ID. Teacher users only see their own active assignments; teacher pricing fields are not submitted.
- Assessment and assignment management controls, including manual grading, are hidden from users without the corresponding manage permission.
- Assessment settings remain editable after attempts have started, matching the current API behavior; question editing remains locked after the first attempt.
- Student submission attachment upload and deletion controls are hidden after the due date or grading. The API attachment endpoints enforce the same lock. Preview attachment downloads also require the parent course to be published.
- Lesson attachment downloads by learners (including enrolled students and preview visitors) now require both the course and lesson to be published; authorized course managers retain management access. The same rule is enforced in API and Web.
- Students can remove their own submission attachments through the Web UI while the submission is still open.

- Announcement management controls are permission-gated; teachers who have management permission can target only their own announcements and assigned classrooms, with student/parent audiences only.
- Academic-year, school-structure, attendance, member, and role mutation controls are gated by their matching `*.manage` permission; academic-year and school-structure controls also retain the API's explicit TEACHER-role restriction.
- Teacher roster and attendance forms now list only the active classrooms and academic years assigned to that teacher, matching the server-side scope checks.
- Web attendance session creation, viewing, updating, and marking now invoke `AttendanceSessionPolicy`, matching the API requirement that teacher access must be tied to an active assignment for the exact academic year; sessions without an academic year are not manageable by teachers.
- Billing now supports adding, editing, activating/deactivating, and removing organization bank-account entries in the Web form, respecting the API's 1–10 account validation limit.
- Course edit forms retain the course's existing teacher assignment option even if that assignment is now inactive, so managers can update other course fields without unintentionally detaching it.

- Tugas yang sudah berstatus `GRADED` kini terkunci dari pengiriman ulang isi tugas di API dan Web; nilai, umpan balik, serta status penilaiannya tidak dapat dihapus oleh siswa melalui submit ulang.

- Form pengerjaan assessment kini mengirimkan nilai kosong secara eksplisit untuk soal pilihan yang tidak dijawab; nilai kosong dibersihkan sebelum penilaian sehingga tidak menyebabkan validasi gagal atau mengubah hasil jawaban pilihan ganda.
- Penilaian jawaban manual pada Web kini berjalan dalam transaksi, mengunci attempt/jawaban saat diproses, dan menolak ID jawaban yang bukan milik attempt atau bukan tipe jawaban manual; kegagalan satu nilai tidak meninggalkan nilai parsial.

- Ringkasan progres belajar orang tua menghitung penyebut dari seluruh materi berstatus `PUBLISHED` dan pembilang hanya dari materi terpublikasi yang selesai, bukan sekadar jumlah baris progres yang pernah dibuat.

- Pemeriksaan langganan Web kini memakai hasil lookup yang sama dalam satu request untuk middleware akses, pemeriksaan fitur, video, dan sertifikat; menghindari query langganan berulang tanpa mengubah aturan akses.

- Laporan siswa kini mem-paginate riwayat kursus, percobaan assessment, dan pengumpulan tugas secara terpisah (20 baris per halaman) serta hanya eager-load kolom identitas relasi yang ditampilkan; ini mencegah satu halaman memuat seluruh riwayat siswa sekaligus.

### Optimasi daftar roster dan absensi
- Daftar penugasan guru, pendaftaran siswa, relasi wali, dan sesi absensi menggunakan pagination server-side 25 data per halaman.
- Eager loading relasi yang ditampilkan tetap dipertahankan; form edit modal hanya dirender untuk data pada halaman aktif. DataTables tidak diaktifkan pada daftar roster karena akan membuat pagination browser bertumpuk dengan pagination Laravel.

### Optimasi master sekolah dan pembelajaran
- Master struktur sekolah, kursus, assessment, dan assignment menggunakan pagination server-side 25 data per halaman.
- Relasi yang ditampilkan tetap dihitung/dimuat melalui eager loading atau `withCount`; modal edit hanya dirender untuk baris di halaman aktif.
- Pilihan tingkat kelas hanya dimuat pada master ruang kelas, dan pilihan departemen hanya dimuat pada master mata pelajaran.
- DataTables tetap aktif pada data halaman yang sedang dibuka; pencarian dan pengurutan browser tidak mencakup halaman server lainnya.

### Optimasi aktivitas belajar
- Daftar assessment tersedia dan tugas siswa menggunakan pagination server-side 15 data per halaman.
- Lampiran pada pengumpulan tugas siswa dimuat bersama submission untuk menghindari query relasi berulang di tampilan.
- Materi kursus siswa memuat relasi video dan lampiran secara eager loading agar daftar materi tidak memicu N+1 query.
- Riwayat attempt assessment dan submission assignment tetap menggunakan pagination 20 data per halaman.


- Dropdown semester pada form penugasan guru kini mengikuti tahun ajaran yang dipilih; semester dari tahun ajaran lain dinonaktifkan di UI dan tetap divalidasi oleh server.
- Navigasi desktop/sidebar dan mobile kini menampilkan tautan asesmen, tugas, kotak masuk pengumuman, kehadiran siswa, serta tagihan sesuai role dan permission yang relevan.
- Pengumuman organisasi tanpa target kelas kini ikut tampil pada dashboard dan kotak masuk guru; query Web dan API diselaraskan dengan cakupan pengumuman global.
- Validasi edit kursus kini mengizinkan manager mempertahankan teacher assignment lama yang sudah nonaktif, tanpa membuka pilihan assignment nonaktif lain.

- Form pendaftaran siswa dan sesi kehadiran guru kini memfilter pilihan kelas berdasarkan pasangan kelas/tahun ajaran yang benar-benar ditugaskan kepada guru. Tahun ajaran diwajibkan saat guru membuat sesi kehadiran; server tetap memvalidasi pasangan tersebut melalui policy.

- Form edit roster kini mempertahankan relasi anggota yang sudah nonaktif (guru/siswa/wali), mata pelajaran, atau kelas lama tanpa membuka pilihan anggota nonaktif lain. Validasi server hanya mengizinkan mempertahankan ID relasi lama tersebut.

- Form modal roster, struktur sekolah, dan akademik kini menyimpan input lama serta membuka kembali modal yang tepat setelah validasi gagal. Form sesi kehadiran juga mempertahankan pilihan dan nilai yang sudah diisi.

- Form asesmen, pertanyaan, tugas, penyerahan tugas, dan penilaian kini mempertahankan nilai input setelah validasi gagal. Form edit berbasis `<details>` dibuka kembali otomatis; modal edit pertanyaan juga dibuka kembali ke record yang dikirim.

### Optimasi pengumuman dan audit daftar akhir
- Daftar pengumuman pengelola/guru menggunakan pagination server-side 25 data per halaman; filter organisasi dan cakupan kelas guru tetap diterapkan sebelum pagination.
- Daftar pengumuman pengguna, activity log, laporan kursus, laporan kehadiran, laporan siswa, pesanan, dan invoice telah menggunakan pagination.
- DataTables pada daftar master tetap bekerja pada data halaman yang sedang ditampilkan; pencarian dan pengurutan browser bukan pencarian global lintas halaman server.


- Tabel roster mempertahankan pagination server-side Laravel tanpa inisialisasi DataTables di sisi browser, sehingga tidak ada pagination ganda atau pencarian yang keliru hanya pada baris halaman aktif.
- Upload lampiran dan video Web kini membersihkan file fisik baru jika penyimpanan record database gagal. Pembaruan metadata video dan lesson dijalankan dalam satu transaksi; file video lama baru dihapus setelah transaksi berhasil.
- Pengiriman bukti pembayaran manual pada API dan Web kini mengunci payment/order saat menyimpan status dan audit event. Jika transaksi database gagal, file baru dibersihkan; file bukti lama baru dihapus setelah commit berhasil.
- Permintaan refund Midtrans pada API dan Web kini mengubah status ke `REFUND_PENDING` dalam transaksi singkat sebelum menghubungi gateway di luar database lock. Status tetap dapat dicoba ulang setelah timeout, menggunakan refund key yang stabil untuk idempotensi.
- Checkout Web mengambil ulang nama, harga, mata uang, dan metadata paket/kursus dari record yang sudah dikunci di dalam transaksi, sehingga snapshot pesanan tidak memakai nilai lama jika data katalog berubah bersamaan.


### Form UX and validation
- Formulir relasional pada roster, kursus, struktur sekolah, pengumuman, dan penambahan anggota memakai Tom Select untuk pencarian dropdown tanpa mengubah nilai ID yang dikirim ke server. Dropdown dependent yang perlu di-refresh oleh Materialize tetap menggunakan kontrol native agar perilaku filter tahun ajaran/kelas tidak rusak.
- Form create/update modal dan inline edit memulihkan nilai input sesuai form yang gagal divalidasi, bukan menyebarkan input lama ke seluruh modal edit pada halaman.
- Tom Select dimuat melalui CDN pada layout Web dan hanya diinisialisasi pada elemen berkelas `js-searchable`; pilihan yang tidak memerlukan pencarian tetap menggunakan Materialize FormSelect.
- Form pengumuman, role, organisasi, anggota, akademik, struktur sekolah, roster, assessment, assignment, dan absensi telah diperbaiki agar nilai create/edit tetap konsisten saat validasi gagal.

- Form edit materi, semester, pertanyaan assessment, penilaian tugas, pengiriman tugas siswa, progres materi, penandaan kehadiran, verifikasi pembayaran, dan refund kini memulihkan input hanya pada record/form yang mengalami validasi gagal.


### Final Blade form audit
- Create and update forms now carry a form-specific validation marker where multiple forms share a page. Old input is restored only to the form/record that failed validation, including academic years/terms, school structure, roster, members/roles, assessments/questions, assignments, attendance, announcements, organizations, lessons, grading, learner submissions, payment review, and refunds.
- Materialize floating labels are refreshed after initialization so prefilled and validation-restored fields remain readable.
- Tom Select is applied only to relationship selectors marked `js-searchable`. If the CDN library is unavailable, the original Materialize select remains initialized and usable.
- Dependent year/class selectors remain native Materialize controls to preserve their existing filtering behavior. File inputs are intentionally not repopulated after validation because browsers prohibit restoring local file selections.


## Bookmarks

- Students can bookmark published courses and published lessons they are authorized to access (active/completed enrollment, or a public preview lesson).
- Course and lesson bookmarks are stored independently and scoped by organization and user.
- Web provides a personal bookmark listing and add/remove controls in the course catalog and lesson list; API provides matching list/add/remove endpoints.
- Bookmarking does not enroll the student or change lesson progress.


## Course discussions and Q&A

- API and Blade Web support course discussion listing, student question creation, and replies.
- Discussion threads belong to the active organization and published course; an optional lesson association is validated against that same course.
- Students must have an active/completed enrollment to view and participate. Assigned active course teachers can view and reply. Organization OWNER/ADMIN roles can view for oversight.
- New threads are created by enrolled students. Replies are available while a thread remains OPEN.
- The MVP supports flat replies, thread close/reopen, pin/unpin, hide/restore moderation, and moderator deletion of inappropriate replies. Assigned active course teachers and organization OWNER/ADMIN can moderate; hidden threads are excluded from learner views.
- Moderation changes are stored in `activity_logs` as UPDATE events with old/new values; reply removal is stored as a DELETE event. Activity history is visible to members with `activity.view` permission.
- Database notifications are generated for replies to a user's discussion and teacher responses to a user's course review. Web and API inboxes support listing, marking one read, and marking all read, scoped to the active organization.
- Email/push delivery, queued notifications, nested replies, and automated report notifications remain out of scope.


## Learning content reactions

- Students with an active/completed course enrollment, assigned active course teachers, and organization OWNER/ADMIN members can like or unlike published lessons, course discussion threads, and discussion replies.
- Each user can have at most one reaction per content item within an organization. The database unique key prevents duplicate likes.
- API exposes POST/DELETE reaction endpoints; Web exposes CSRF-protected POST/DELETE routes and renders the current user's reaction state and total counts.
- Reactions are scoped to the active organization and are not a rating/review system.


## Course ratings and reviews

- Students with an active/completed enrollment can submit one 1–5 star rating and written review after completing at least one published lesson in that course.
- Students can edit or delete their own review. A unique organization/course/user database key enforces one review per student per course.
- Assigned active course teachers and organization OWNER/ADMIN members can respond to reviews from the course management page.
- Average rating and review count are scoped to the active organization and displayed in the public catalog.
- API: GET/POST `/organization/courses/{courseId}/reviews`; PUT/DELETE `/organization/course-reviews/{reviewId}`; PUT `/organization/course-reviews/{reviewId}/response`.
- Web routes provide student create/edit/delete and teacher response actions with session authentication, CSRF protection, validation, and throttling.


## Discussion moderation and notifications

- Web moderation: PATCH `/my-courses/{course}/discussions/{discussion}/moderation` with either `status=OPEN|CLOSED|HIDDEN` or `is_pinned=0|1`.
- API moderation: PATCH `/organization/courses/{courseId}/discussions/{discussionId}/moderation` with the same fields.
- Only assigned active course teachers and organization OWNER/ADMIN can moderate. HIDDEN discussions are not returned to learner views; moderators can restore them.
- Database notifications are created when a discussion receives a reply and when a teacher responds to a course review. The sender is not notified about their own action.
- Web inbox: `/notifications`; API inbox: GET `/organization/notifications`, PATCH `/organization/notifications/{notificationId}/read`, PATCH `/organization/notifications/read-all`.
- Notification records are filtered by authenticated user and active organization. Email, push, and queue delivery are not included in this MVP.


## Interaction feature audit hardening

- API bookmark listing now enforces the same STUDENT role restriction as the Web bookmark page. Catalog bookmark/enrollment/checkout controls are shown only to STUDENT members.
- Both Web and API reaction endpoints reject hidden discussion threads and their replies, including direct endpoint calls.
- Notification read redirects accept only application-relative paths; absolute and protocol-relative destinations fall back to the notification inbox.
- Student, teacher, admin, and platform mobile navigation now expose the notification inbox.
- Discussion reports retain the reported target type, ID, and content snapshot even if a moderator later deletes the reply. A nullable unique open-report key prevents duplicate OPEN reports for the same reporter/target, including concurrent submissions; the key is released when a moderator reviews the report.
- Editing a course review clears any prior teacher response and its responder/timestamp in both Web and API, preventing a response to an earlier review version from appearing as a response to the edited text.
- The student mobile navigation now includes both Notifications and My Bookmarks.

## Discussion editing and content reports

- Authors can edit their own discussion question while the thread is OPEN: Web PATCH `/my-courses/{course}/discussions/{discussion}`; API PATCH `/organization/courses/{courseId}/discussions/{discussionId}`.
- Authors can edit their own reply while the parent thread is OPEN: Web PATCH `/my-courses/{course}/discussions/{discussion}/replies/{reply}`; API PATCH `/organization/courses/{courseId}/discussions/{discussionId}/replies/{replyId}`.
- Every edit records before/after content in the organization activity log. Other users cannot edit the content.
- Enrolled students can report another user's question or reply with one reason (SPAM, HARASSMENT, INAPPROPRIATE, MISINFORMATION, OTHER) and optional details. A duplicate OPEN report by the same student for the same target is rejected.
- Web report submission: POST `/my-courses/{course}/discussions/{discussion}/reports`; moderator inbox: GET `/my-courses/{course}/discussion-reports`; review: PATCH `/my-courses/{course}/discussion-reports/{report}`.
- API report submission: POST `/organization/courses/{courseId}/discussions/{discussionId}/reports`; moderator inbox: GET `/organization/courses/{courseId}/discussion-reports`; review: PATCH `/organization/courses/{courseId}/discussion-reports/{reportId}`.
- Only assigned active course teachers and organization OWNER/ADMIN can review reports. Status values are REVIEWED, RESOLVED, and REJECTED; report creation and each review decision are recorded in the organization activity log with actor and request metadata.

## Discussion moderation audit trail

- Web: DELETE `/my-courses/{course}/discussions/{discussion}/replies/{reply}` removes a reply after moderator authorization.
- API: DELETE `/organization/courses/{courseId}/discussions/{discussionId}/replies/{replyId}` provides the equivalent action.
- Reply deletion also removes its content reactions and records the reply body, author ID, discussion ID, moderator, timestamp, and request metadata in the activity log before deletion.
- Discussion status/pin changes create UPDATE activity log entries containing the previous and new values.
- Members with `activity.view` permission can inspect the history at `/activity-logs`; the Web page now displays before/after values for each entry.

## Learning activity audit coverage and report notifications

- Creating a discussion question and creating a reply are recorded in the organization activity log for both Web and API.
- Course review create (including first create versus subsequent upsert), update, delete, and teacher/admin response actions are recorded with actor, subject, event, and before/after values where applicable.
- Existing discussion/reply edits, moderation, reply deletion, and report create/review audit entries remain in place.
- A newly created discussion report now triggers a database notification to active organization OWNER/ADMIN members and the course's assigned teacher. The reporter is excluded; recipients are deduplicated. Notifications link back to the course discussion page.
- Notifications use Laravel's existing database notification channel; no mail, push, queue worker, or real-time delivery is implied.


## Audit corrections on `monolit`

- Organization creation/provisioning is now centralized in `App\\Modules\\Core\\Services\\OrganizationProvisioningService`, used by both Core API and Web controllers. Role creation, permission assignment, owner membership creation, and deleted-slug collision checks therefore share one transaction and one implementation.

- API course create/update now accepts an explicitly empty optional teacher assignment consistently with Web; course update can retain the course's existing inactive assignment without allowing a different inactive assignment to be selected.
- API roster updates now allow an existing inactive teacher, student, or guardian relationship to remain attached to the same record, matching Web. New or replacement relationships must still reference active organization members.

- Core Web authentication now resolves login, forgot-password, and reset-password views from the existing `core.auth.*` namespace.
- ACL Web role management now resolves the existing `acl.access.roles` view.
- ACL API now exposes `DELETE /organization/members/{user}` to deactivate an active organization membership. The endpoint uses the same safeguards as Web: OWNER membership cannot be removed and users cannot remove their own membership through this action.
- Attendance session update/delete remain Web management actions; the API does not expose those operations. This is an intentional transport-scope difference unless a separate API contract requires them.
- These changes have been committed to `monolit`. Runtime verification (PHP lint, route:list, and browser/API requests) has not yet been performed.


## Global ACL administration

- Web administration is available at `/platform/access` for actors with `platform.role.view`; write controls require `platform.role.manage`.
- Authenticated API administration is available under `/api/admin/acl`: GET roles, GET users (role managers only), POST/PATCH/DELETE roles, and POST/DELETE assignments.
- Global role and permission queries require `scope=GLOBAL` and `organization_id IS NULL`; organization role endpoints explicitly create and query `scope=ORGANIZATION`.
- Global permissions are defined by the application seeder and are read-only in the UI. Administrators configure roles by assigning existing permission keys.
- Delegated role managers may only grant permissions they already hold, both when editing a custom role and when assigning it. This prevents a role manager from creating a more privileged role and self-assigning it.
- System global roles cannot be edited/deleted through custom role endpoints; assigning or revoking system roles is restricted to SUPERADMIN.
- User lookup for global role assignment is searchable by name/email and paginated; the API user lookup is restricted to `platform.role.manage`.
- Global role assignment uses the shared `GlobalRoleAssignmentService`; Web and API do not write the pivot table directly.
- These additions do not introduce an active-organization dependency into Global ACL routes. Global scope remains distinct from organization membership and LMS tenant authorization.
- GitHub Actions runtime smoke checks passed on the ACL implementation commit: Composer manifest, dependency installation, PHP syntax, Laravel route registration, Blade compilation, and database migrations (run #763). Seeder behavior and end-to-end browser/API authorization scenarios still need dedicated verification. Unit tests remain paused by project decision.

## ACL security audit hardening

- Global SUPERADMIN override now applies only to permission keys registered with GLOBAL scope; it does not grant arbitrary permission strings or organization permissions.
- Global and organization role assignment services reject roles containing null-scope or cross-scope permissions.
- Organization role assignment checks that the role belongs to the active organization and that the assigning actor holds every organization permission included in that role.
- Global role assignment checks that delegated administrators hold every global permission included in the role; system global roles remain SUPERADMIN-only.
- Core Web owner-only organization changes and Web ACL member removal resolve OWNER through the canonical organization role ID, not the legacy pivot label.
- Organization role name validation includes ORGANIZATION scope; global role validation includes GLOBAL scope and null organization ID.
- These safeguards are shared by Web/API where the same operation exists. Social friendship/profile/block/privacy routes remain account-scoped and do not inherit LMS organization ACL.
- Global platform user/organization lifecycle permissions and Social moderation permissions are reserved keys, not implemented feature routes. LMS discussion reports/moderation remain LMS organization workflows and must not be authorized with Social moderation permissions.

