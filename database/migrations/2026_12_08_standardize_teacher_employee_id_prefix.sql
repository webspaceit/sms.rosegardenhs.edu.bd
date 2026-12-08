-- Standardize teacher Employee IDs on the app's TCH-### prefix.
-- Run once on each existing database (local and hosted) after taking a backup.
-- Existing TCH IDs are preserved. Other IDs are reassigned sequential TCH IDs
-- after the current highest TCH number; teacher records and linked accounts stay intact.

SET @next_teacher_number := (
    SELECT COALESCE(MAX(CAST(SUBSTRING(employee_id, 5) AS UNSIGNED)), 0)
    FROM teachers
    WHERE employee_id REGEXP '^TCH-[0-9]+$'
);

CREATE TEMPORARY TABLE tmp_teacher_employee_id_map (
    teacher_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    new_employee_id VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO tmp_teacher_employee_id_map (teacher_id, new_employee_id)
SELECT id, CONCAT('TCH-', LPAD((@next_teacher_number := @next_teacher_number + 1), 3, '0'))
FROM teachers
WHERE employee_id NOT REGEXP '^TCH-[0-9]+$'
ORDER BY id;

UPDATE teachers AS teacher
JOIN tmp_teacher_employee_id_map AS id_map ON id_map.teacher_id = teacher.id
SET teacher.employee_id = id_map.new_employee_id;

DROP TEMPORARY TABLE tmp_teacher_employee_id_map;
