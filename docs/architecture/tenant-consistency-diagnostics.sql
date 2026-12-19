-- Tenant consistency diagnostics (READ ONLY)
-- Target: MySQL 8.0+ / MariaDB compatible SELECT syntax.
-- Run against a recent backup or replica first. These queries do not modify data.
-- Every result row is a candidate requiring review; do not auto-delete or auto-reassign.

-- 1. Classrooms whose grade level belongs to another organization.
SELECT c.id, c.organization_id, c.grade_level_id, g.organization_id AS parent_organization_id
FROM classrooms c
JOIN grade_levels g ON g.id = c.grade_level_id
WHERE c.organization_id <> g.organization_id;

-- 2. Subjects whose department belongs to another organization.
SELECT s.id, s.organization_id, s.department_id, d.organization_id AS parent_organization_id
FROM subjects s
JOIN departments d ON d.id = s.department_id
WHERE s.department_id IS NOT NULL
  AND s.organization_id <> d.organization_id;

-- 3. Teacher assignments with mismatched academic year, term, subject, or classroom.
SELECT ta.id, ta.organization_id,
       ay.organization_id AS academic_year_organization_id,
       at_year.organization_id AS academic_term_organization_id,
       s.organization_id AS subject_organization_id,
       c.organization_id AS classroom_organization_id
FROM teacher_assignments ta
JOIN academic_years ay ON ay.id = ta.academic_year_id
LEFT JOIN academic_terms at ON at.id = ta.academic_term_id
LEFT JOIN academic_years at_year ON at_year.id = at.academic_year_id
JOIN subjects s ON s.id = ta.subject_id
JOIN classrooms c ON c.id = ta.classroom_id
WHERE ta.organization_id <> ay.organization_id
   OR (ta.academic_term_id IS NOT NULL AND ta.organization_id <> at_year.organization_id)
   OR ta.organization_id <> s.organization_id
   OR ta.organization_id <> c.organization_id;

-- 4. Student enrollments with mismatched academic year or classroom.
SELECT se.id, se.organization_id,
       ay.organization_id AS academic_year_organization_id,
       c.organization_id AS classroom_organization_id
FROM student_enrollments se
JOIN academic_years ay ON ay.id = se.academic_year_id
JOIN classrooms c ON c.id = se.classroom_id
WHERE se.organization_id <> ay.organization_id
   OR se.organization_id <> c.organization_id;

-- 5. Student guardians: flag self-links and missing organization memberships.
-- Membership absence is a review candidate; confirm guardian membership policy before repair.
SELECT sg.id, sg.organization_id, sg.student_id, sg.guardian_id,
       student_membership.status AS student_membership_status,
       guardian_membership.status AS guardian_membership_status
FROM student_guardians sg
LEFT JOIN organization_user student_membership
       ON student_membership.organization_id = sg.organization_id
      AND student_membership.user_id = sg.student_id
LEFT JOIN organization_user guardian_membership
       ON guardian_membership.organization_id = sg.organization_id
      AND guardian_membership.user_id = sg.guardian_id
WHERE sg.student_id = sg.guardian_id
   OR student_membership.id IS NULL
   OR guardian_membership.id IS NULL;

-- 6. Course enrollments whose organization differs from the course organization.
SELECT ce.id, ce.organization_id, ce.course_id, c.organization_id AS course_organization_id
FROM course_enrollments ce
JOIN courses c ON c.id = ce.course_id
WHERE ce.organization_id <> c.organization_id;

-- 7. Assessments whose organization differs from their course.
SELECT a.id, a.organization_id, a.course_id, c.organization_id AS course_organization_id
FROM assessments a
JOIN courses c ON c.id = a.course_id
WHERE a.organization_id <> c.organization_id;

-- 8. Assessment attempts whose organization differs from their assessment.
SELECT aa.id, aa.organization_id, aa.assessment_id,
       a.organization_id AS assessment_organization_id
FROM assessment_attempts aa
JOIN assessments a ON a.id = aa.assessment_id
WHERE aa.organization_id <> a.organization_id;

-- 9. Assessment answers whose question does not belong to the attempt's assessment.
SELECT ans.id, ans.assessment_attempt_id, ans.assessment_question_id,
       att.assessment_id AS attempt_assessment_id,
       q.assessment_id AS question_assessment_id
FROM assessment_answers ans
JOIN assessment_attempts att ON att.id = ans.assessment_attempt_id
JOIN assessment_questions q ON q.id = ans.assessment_question_id
WHERE att.assessment_id <> q.assessment_id;

-- 10. Assignments whose organization differs from their course.
SELECT a.id, a.organization_id, a.course_id, c.organization_id AS course_organization_id
FROM assignments a
JOIN courses c ON c.id = a.course_id
WHERE a.organization_id <> c.organization_id;

-- 11. Assignment submissions whose organization differs from their assignment.
SELECT s.id, s.organization_id, s.assignment_id,
       a.organization_id AS assignment_organization_id
FROM assignment_submissions s
JOIN assignments a ON a.id = s.assignment_id
WHERE s.organization_id <> a.organization_id;

-- 12. Attendance sessions whose classroom or academic year belongs to another organization.
SELECT ats.id, ats.organization_id, ats.classroom_id, ats.academic_year_id,
       c.organization_id AS classroom_organization_id,
       ay.organization_id AS academic_year_organization_id
FROM attendance_sessions ats
JOIN classrooms c ON c.id = ats.classroom_id
LEFT JOIN academic_years ay ON ay.id = ats.academic_year_id
WHERE ats.organization_id <> c.organization_id
   OR (ats.academic_year_id IS NOT NULL AND ats.organization_id <> ay.organization_id);

-- 13. Bookmarks with zero or two targets, or a target from another organization.
SELECT b.id, b.organization_id, b.user_id, b.course_id, b.lesson_id,
       c.organization_id AS course_organization_id,
       lc.organization_id AS lesson_organization_id
FROM bookmarks b
LEFT JOIN courses c ON c.id = b.course_id
LEFT JOIN lessons l ON l.id = b.lesson_id
LEFT JOIN courses lc ON lc.id = l.course_id
WHERE ((b.course_id IS NULL AND b.lesson_id IS NULL)
    OR (b.course_id IS NOT NULL AND b.lesson_id IS NOT NULL))
   OR (b.course_id IS NOT NULL AND b.organization_id <> c.organization_id)
   OR (b.lesson_id IS NOT NULL AND b.organization_id <> lc.organization_id);

-- 14. Discussions whose course/lesson relationship or organization is inconsistent.
SELECT d.id, d.organization_id, d.course_id, d.lesson_id,
       c.organization_id AS course_organization_id,
       lc.id AS lesson_course_id
FROM course_discussions d
JOIN courses c ON c.id = d.course_id
LEFT JOIN lessons l ON l.id = d.lesson_id
LEFT JOIN courses lc ON lc.id = l.course_id
WHERE d.organization_id <> c.organization_id
   OR (d.lesson_id IS NOT NULL AND l.id IS NULL)
   OR (d.lesson_id IS NOT NULL AND l.course_id <> d.course_id);

-- 15. Reviews whose organization differs from the course.
SELECT r.id, r.organization_id, r.course_id, c.organization_id AS course_organization_id
FROM course_reviews r
JOIN courses c ON c.id = r.course_id
WHERE r.organization_id <> c.organization_id;

-- 16. Discussion reports whose discussion or reply does not match the report target discussion.
SELECT r.id, r.organization_id, r.discussion_id, r.reply_id,
       d.organization_id AS discussion_organization_id,
       rp.discussion_id AS reply_discussion_id
FROM course_discussion_reports r
JOIN course_discussions d ON d.id = r.discussion_id
LEFT JOIN course_discussion_replies rp ON rp.id = r.reply_id
WHERE r.organization_id <> d.organization_id
   OR (r.reply_id IS NOT NULL AND (rp.id IS NULL OR rp.discussion_id <> r.discussion_id));

-- 17. Duplicate / malformed report target keys (review before changing any key values).
SELECT organization_id, reporter_id, open_report_key, COUNT(*) AS row_count
FROM course_discussion_reports
WHERE open_report_key IS NOT NULL
GROUP BY organization_id, reporter_id, open_report_key
HAVING COUNT(*) > 1;

-- 18. Course enrollments whose user has no membership record in the same organization.
SELECT ce.id, ce.organization_id, ce.course_id, ce.user_id
FROM course_enrollments ce
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = ce.organization_id AND ou.user_id = ce.user_id
);

-- 19. Assessment attempts whose user has no membership record in the same organization.
SELECT aa.id, aa.organization_id, aa.assessment_id, aa.user_id
FROM assessment_attempts aa
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = aa.organization_id AND ou.user_id = aa.user_id
);

-- 20. Assignment submissions whose user has no membership record in the same organization.
SELECT s.id, s.organization_id, s.assignment_id, s.user_id
FROM assignment_submissions s
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = s.organization_id AND ou.user_id = s.user_id
);

-- 21. Attendance records where the student has no membership in the session organization.
SELECT ar.id, ats.organization_id, ar.attendance_session_id, ar.student_id
FROM attendance_records ar
JOIN attendance_sessions ats ON ats.id = ar.attendance_session_id
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = ats.organization_id AND ou.user_id = ar.student_id
);

-- 22. Bookmark owners without membership in the bookmark organization.
SELECT b.id, b.organization_id, b.user_id
FROM bookmarks b
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = b.organization_id AND ou.user_id = b.user_id
);

-- 23. Discussion authors without membership in the discussion organization.
SELECT d.id, d.organization_id, d.user_id
FROM course_discussions d
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = d.organization_id AND ou.user_id = d.user_id
);

-- 24. Review authors without membership in the review organization.
SELECT r.id, r.organization_id, r.user_id
FROM course_reviews r
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = r.organization_id AND ou.user_id = r.user_id
);

-- 25. Content reactions with a morph type outside the supported LMS target set.
-- The Web/API write paths currently support these compatibility model classes.
-- Unknown types may be legacy data or a new target; review before cleanup.
SELECT id, organization_id, user_id, reactable_type, reactable_id
FROM content_reactions
WHERE reactable_type NOT IN (
    'App\\Models\\Lesson',
    'App\\Models\\CourseDiscussion',
    'App\\Models\\CourseDiscussionReply'
);

-- 26. Reactions whose supported target is missing or belongs to another organization.
-- Polymorphic references cannot use a conventional foreign key to all target tables.
SELECT cr.id, cr.organization_id, cr.reactable_type, cr.reactable_id,
       l.id AS lesson_id, lc.organization_id AS lesson_organization_id,
       d.id AS discussion_id, d.organization_id AS discussion_organization_id,
       rp.id AS reply_id, rd.organization_id AS reply_organization_id
FROM content_reactions cr
LEFT JOIN lessons l
       ON cr.reactable_type = 'App\\Models\\Lesson'
      AND l.id = cr.reactable_id
LEFT JOIN courses lc ON lc.id = l.course_id
LEFT JOIN course_discussions d
       ON cr.reactable_type = 'App\\Models\\CourseDiscussion'
      AND d.id = cr.reactable_id
LEFT JOIN course_discussion_replies rp
       ON cr.reactable_type = 'App\\Models\\CourseDiscussionReply'
      AND rp.id = cr.reactable_id
LEFT JOIN course_discussions rd ON rd.id = rp.discussion_id
WHERE (cr.reactable_type = 'App\\Models\\Lesson'
       AND (l.id IS NULL OR lc.organization_id <> cr.organization_id))
   OR (cr.reactable_type = 'App\\Models\\CourseDiscussion'
       AND (d.id IS NULL OR d.organization_id <> cr.organization_id))
   OR (cr.reactable_type = 'App\\Models\\CourseDiscussionReply'
       AND (rp.id IS NULL OR rd.organization_id <> cr.organization_id));

-- 27. Teacher assignments whose teacher has no membership record in the organization.
SELECT ta.id, ta.organization_id, ta.teacher_id
FROM teacher_assignments ta
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = ta.organization_id AND ou.user_id = ta.teacher_id
);

-- 28. Student enrollments whose student has no membership record in the organization.
SELECT se.id, se.organization_id, se.student_id
FROM student_enrollments se
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = se.organization_id AND ou.user_id = se.student_id
);

-- 29. Discussion replies whose author has no membership in the discussion organization.
SELECT rp.id, d.organization_id, rp.discussion_id, rp.user_id
FROM course_discussion_replies rp
JOIN course_discussions d ON d.id = rp.discussion_id
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = d.organization_id AND ou.user_id = rp.user_id
);

-- 30. Content reaction owners whose user has no membership in the reaction organization.
SELECT cr.id, cr.organization_id, cr.user_id
FROM content_reactions cr
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = cr.organization_id AND ou.user_id = cr.user_id
);

-- 31. Announcement reads whose reader has no membership in the announcement organization.
SELECT ar.id, a.organization_id, ar.announcement_id, ar.user_id
FROM announcement_reads ar
JOIN announcements a ON a.id = ar.announcement_id
WHERE NOT EXISTS (
    SELECT 1 FROM organization_user ou
    WHERE ou.organization_id = a.organization_id AND ou.user_id = ar.user_id
);

-- Do not add constraints until all candidate rows have been reviewed and reconciled.
