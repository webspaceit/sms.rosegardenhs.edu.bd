-- Add administrator-controlled order for workbook subject categories.
SET @subject_type_sort_order_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'subject_types'
      AND column_name = 'sort_order'
);
SET @subject_type_sort_order_ddl = IF(
    @subject_type_sort_order_exists = 0,
    'ALTER TABLE subject_types ADD COLUMN sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER name',
    'SET @subject_type_sort_order_noop = 1'
);
PREPARE subject_type_sort_order_stmt FROM @subject_type_sort_order_ddl;
EXECUTE subject_type_sort_order_stmt;
DEALLOCATE PREPARE subject_type_sort_order_stmt;

-- Start in workbook sequence. Administrators can change each number afterward.
UPDATE subject_types
SET sort_order = CASE LOWER(TRIM(name))
    WHEN 'main subject' THEN 1
    WHEN '4th subject' THEN 2
    WHEN 'assessment subject' THEN 3
    ELSE 1000 + id
END
WHERE sort_order = 0;
