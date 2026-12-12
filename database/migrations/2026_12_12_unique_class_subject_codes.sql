-- Keep numeric class-subject codes unique within each campus.
-- Empty values are stored as NULL so unassigned codes remain repeatable.
UPDATE class_subject
SET subject_code = NULL
WHERE subject_code IS NOT NULL AND TRIM(subject_code) = '';

SET @class_subject_code_unique_index_exists = (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'class_subject'
      AND index_name = 'class_subject_branch_code_unique'
);
SET @class_subject_code_unique_index_ddl = IF(
    @class_subject_code_unique_index_exists = 0,
    'ALTER TABLE class_subject ADD UNIQUE KEY class_subject_branch_code_unique (branch_id, subject_code)',
    'SET @class_subject_code_unique_index_noop = 1'
);
PREPARE class_subject_code_unique_index_stmt FROM @class_subject_code_unique_index_ddl;
EXECUTE class_subject_code_unique_index_stmt;
DEALLOCATE PREPARE class_subject_code_unique_index_stmt;
