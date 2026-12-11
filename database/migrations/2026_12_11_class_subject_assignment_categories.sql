-- Store the workbook grouping on each class-subject mapping. This is separate
-- from subjects.type_id because a subject can have different roles per class.
SET @class_subject_category_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'class_subject'
      AND column_name = 'assignment_category'
);
SET @class_subject_category_ddl = IF(
    @class_subject_category_column_exists = 0,
    'ALTER TABLE class_subject ADD COLUMN assignment_category VARCHAR(30) NOT NULL DEFAULT ''Main Subject'' AFTER subject_code',
    'SET @class_subject_category_noop = 1'
);
PREPARE class_subject_category_stmt FROM @class_subject_category_ddl;
EXECUTE class_subject_category_stmt;
DEALLOCATE PREPARE class_subject_category_stmt;

-- Workbook assessment subjects are excluded from scored totals. Other existing
-- mappings are Main Subjects unless a later assignment is explicitly changed.
UPDATE class_subject
SET assignment_category = CASE
    WHEN counts_in_result = 0 THEN 'Assessment Subject'
    ELSE 'Main Subject'
END;
