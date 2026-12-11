-- Set the Main Campus Nursery class subjects to match the scored subjects
-- in the first-term result card. Assessment-only subjects are stored separately
-- with counts_in_result=0 by the workbook class-subject migration.

-- Add General Knowledge with its code from the workbook (105).
INSERT INTO subjects (name, code, type, type_id, branch_id)
SELECT 'General Knowledge', '105', 'core', st.id, c.branch_id
FROM classes c
LEFT JOIN subject_types st
  ON st.branch_id = c.branch_id
 AND LOWER(TRIM(st.name)) = 'core'
WHERE c.name = 'Nursery'
  AND c.branch_id = (SELECT id FROM branches WHERE is_main = 1 ORDER BY id LIMIT 1)
  AND NOT EXISTS (
      SELECT 1
      FROM subjects existing
      WHERE existing.branch_id = c.branch_id
        AND existing.name = 'General Knowledge'
  );

-- If the subject was already created without the workbook code, correct it.
UPDATE subjects target
JOIN branches campus ON campus.id = target.branch_id AND campus.is_main = 1
LEFT JOIN subjects existing_code
  ON existing_code.branch_id = target.branch_id
 AND existing_code.code = '105'
 AND existing_code.id <> target.id
SET target.code = '105'
WHERE target.name = 'General Knowledge'
  AND existing_code.id IS NULL;

-- The result-card labels map to the existing canonical subject names:
-- "Religion & Moral Education" -> "Religion".
INSERT INTO class_subject
    (class_id, subject_id, full_marks, pass_marks, sort_order, branch_id)
SELECT c.id, s.id, mapped.full_marks, mapped.pass_marks, mapped.sort_order, c.branch_id
FROM classes c
JOIN (
    SELECT 'Bangla' AS subject_name, 100 AS full_marks, 33 AS pass_marks, 0 AS sort_order
    UNION ALL SELECT 'English', 100, 33, 1
    UNION ALL SELECT 'Mathematics', 100, 33, 2
    UNION ALL SELECT 'Religion', 25, 8, 3
    UNION ALL SELECT 'General Knowledge', 25, 8, 4
) mapped
JOIN subjects s
  ON s.branch_id = c.branch_id
 AND s.name = mapped.subject_name
WHERE c.name = 'Nursery'
  AND c.branch_id = (SELECT id FROM branches WHERE is_main = 1 ORDER BY id LIMIT 1)
ON DUPLICATE KEY UPDATE
    full_marks = VALUES(full_marks),
    pass_marks = VALUES(pass_marks),
    sort_order = VALUES(sort_order),
    updated_at = CURRENT_TIMESTAMP;
