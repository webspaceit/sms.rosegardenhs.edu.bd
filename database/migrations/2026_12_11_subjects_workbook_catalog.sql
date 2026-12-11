-- Keep the Main Campus subject catalog aligned with the workbook mappings.
-- Referenced non-workbook subjects are archived so historical records remain
-- readable; unused extras are removed completely.
SET @subjects_is_active_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'subjects'
      AND column_name = 'is_active'
);
SET @subjects_is_active_ddl = IF(
    @subjects_is_active_column_exists = 0,
    'ALTER TABLE subjects ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER type_id',
    'SET @subjects_is_active_noop = 1'
);
PREPARE subjects_is_active_stmt FROM @subjects_is_active_ddl;
EXECUTE subjects_is_active_stmt;
DEALLOCATE PREPARE subjects_is_active_stmt;

-- The workbook migration rebuilt the class mappings for the represented
-- classes, so a mapped subject is part of the active workbook catalog.
UPDATE subjects s
JOIN branches campus ON campus.id = s.branch_id AND campus.is_main = 1
SET s.is_active = CASE WHEN EXISTS (
    SELECT 1
    FROM class_subject cs
    WHERE cs.subject_id = s.id AND cs.branch_id = s.branch_id
) THEN 1 ELSE 0 END;

-- Delete only inactive subjects with no linked academic or teaching records.
DELETE s
FROM subjects s
JOIN branches campus ON campus.id = s.branch_id AND campus.is_main = 1
WHERE s.is_active = 0
  AND NOT EXISTS (SELECT 1 FROM class_subject x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM teacher_subject x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM class_routines x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM exam_schedules x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM exam_attendances x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM academic_report_marks x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM exam_suggestions x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM online_exams x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM study_materials x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM lesson_plans x WHERE x.subject_id=s.id);

-- Remove the isolated demo-only subject even if it belongs to a secondary
-- campus; it has no workbook match and is only eligible when unreferenced.
DELETE s
FROM subjects s
WHERE s.name = 'Demo Mathematics (sample)'
  AND NOT EXISTS (SELECT 1 FROM class_subject x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM teacher_subject x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM class_routines x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM exam_schedules x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM exam_attendances x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM academic_report_marks x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM exam_suggestions x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM online_exams x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM study_materials x WHERE x.subject_id=s.id)
  AND NOT EXISTS (SELECT 1 FROM lesson_plans x WHERE x.subject_id=s.id);
