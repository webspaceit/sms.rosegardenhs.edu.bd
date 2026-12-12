-- Align Class 9 and TEN subject assignments with SSC_2026_Subject_Index.xlsx.
-- Workbook subject codes are intentionally not imported per request.
-- Existing catalog names are reused for equivalent workbook names to prevent
-- duplicate subjects (for example ICT, Home Economics/Home Science, and BGS).

CREATE TEMPORARY TABLE tmp_ssc_2026_subjects (
    sort_order SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
    workbook_name VARCHAR(150) NOT NULL,
    catalog_name VARCHAR(150) NOT NULL,
    KEY tmp_ssc_catalog_name (catalog_name)
) ENGINE=MEMORY;

INSERT INTO tmp_ssc_2026_subjects (sort_order, workbook_name, catalog_name) VALUES
    (1, 'Bangla 1st Paper', 'Bangla 1st'),
    (2, 'Bangla 2nd Paper', 'Bangla 2nd'),
    (3, 'English 1st Paper', 'English 1st'),
    (4, 'English 2nd Paper', 'English 2nd'),
    (5, 'Mathematics', 'Mathematics'),
    (6, 'Information and Communication Technology', 'ICT'),
    (7, 'Chemistry', 'Chemistry'),
    (8, 'Higher Mathematics', 'Higher Mathematics'),
    (9, 'Physics', 'Physics'),
    (10, 'Biology', 'Biology'),
    (11, 'Bangladesh and Global Studies', 'Bangladesh & Global Studies'),
    (12, 'Science', 'Science'),
    (13, 'Economics', 'Economics'),
    (14, 'Civics and Citizenship', 'Civics and Citizenship'),
    (15, 'History of Bangladesh and World Civilization', 'History'),
    (16, 'Geography and Environment', 'Geography'),
    (17, 'Accounting', 'Accounting'),
    (18, 'Business Entrepreneurship', 'Business Entrepreneurship'),
    (19, 'Finance and Banking', 'Finance & Banking'),
    (20, 'Agriculture Studies', 'Agriculture Studies'),
    (21, 'Home Science', 'Home Economics'),
    (22, 'Arts and Crafts', 'Arts & Crafts'),
    (23, 'Career Education', 'Career Education'),
    (24, 'Physical Education, Health Science and Sports', 'Physical Education & Health'),
    (25, 'Islamic Studies', 'Islamic Studies'),
    (26, 'Hindu Religion Studies', 'Hindu Religion Studies'),
    (27, 'Christian Religion Studies', 'Christian Religion Studies'),
    (28, 'Buddhist Religion Studies', 'Buddhist Religion Studies'),
    (29, 'Arabic', 'Arabic'),
    (30, 'Sanskrit', 'Sanskrit'),
    (31, 'Pali', 'Pali'),
    (32, 'Music', 'Music');

CREATE TEMPORARY TABLE tmp_ssc_2026_target_classes (
    class_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    branch_id BIGINT UNSIGNED NOT NULL,
    class_key VARCHAR(10) NOT NULL
) ENGINE=MEMORY;

INSERT INTO tmp_ssc_2026_target_classes (class_id, branch_id, class_key)
SELECT c.id, c.branch_id,
       CASE WHEN LOWER(TRIM(c.name)) IN ('class 9', 'class nine', 'nine') THEN 'nine' ELSE 'ten' END
FROM classes c
JOIN branches b ON b.id = c.branch_id AND b.is_main = 1
WHERE LOWER(TRIM(c.name)) IN ('class 9', 'class nine', 'nine', 'class 10', 'class ten', 'ten');

-- Reuse the existing Main Campus catalog record when names were abbreviated in
-- the system; create only catalog subjects that are genuinely missing.
INSERT IGNORE INTO subjects (name, code, type, type_id, branch_id)
SELECT DISTINCT workbook_subject.catalog_name, NULL, 'core', NULL, target_class.branch_id
FROM tmp_ssc_2026_subjects workbook_subject
CROSS JOIN tmp_ssc_2026_target_classes target_class
LEFT JOIN subjects existing_subject
  ON existing_subject.branch_id = target_class.branch_id
 AND LOWER(TRIM(existing_subject.name)) = LOWER(TRIM(workbook_subject.catalog_name))
WHERE existing_subject.id IS NULL;

-- Match class assignments to the workbook list in workbook order. Codes remain
-- unset; existing marks and subject catalog records are not deleted.
INSERT INTO class_subject
    (class_id, subject_id, branch_id, subject_code, assignment_category, counts_in_result, sort_order)
SELECT target_class.class_id, catalog_subject.id, target_class.branch_id,
       NULL, 'Main Subject', 1, workbook_subject.sort_order
FROM tmp_ssc_2026_subjects workbook_subject
CROSS JOIN tmp_ssc_2026_target_classes target_class
JOIN subjects catalog_subject
  ON catalog_subject.branch_id = target_class.branch_id
 AND LOWER(TRIM(catalog_subject.name)) = LOWER(TRIM(workbook_subject.catalog_name))
ORDER BY target_class.class_id, workbook_subject.sort_order
ON DUPLICATE KEY UPDATE
    assignment_category = 'Main Subject',
    counts_in_result = 1,
    sort_order = VALUES(sort_order),
    updated_at = CURRENT_TIMESTAMP;

-- Remove only obsolete class-subject links for Class 9/TEN. Catalog subjects,
-- historical result rows, schedules, and other class assignments are retained.
DELETE class_mapping
FROM class_subject class_mapping
JOIN tmp_ssc_2026_target_classes target_class
  ON target_class.class_id = class_mapping.class_id
 AND target_class.branch_id = class_mapping.branch_id
JOIN subjects catalog_subject ON catalog_subject.id = class_mapping.subject_id
LEFT JOIN tmp_ssc_2026_subjects workbook_subject
  ON LOWER(TRIM(workbook_subject.catalog_name)) = LOWER(TRIM(catalog_subject.name))
WHERE workbook_subject.sort_order IS NULL;

DROP TEMPORARY TABLE tmp_ssc_2026_target_classes;
DROP TEMPORARY TABLE tmp_ssc_2026_subjects;
