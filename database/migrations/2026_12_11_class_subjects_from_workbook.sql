-- Match the Main Campus class-subject assignments to "Class wise Subject list.xlsx".
-- Main Subject rows count in results; Assessment Subject rows are retained as
-- class subjects but excluded from scored totals. Optional 4th-subject choices
-- are not coded in the workbook and are not added.
-- The workbook has class-specific codes through Class Eight; Class Nine and Ten
-- do not have codes in the workbook, so their subject_code remains NULL.

-- Add class-scoped subject codes without changing the shared subjects catalog.
SET @class_subject_code_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'class_subject'
      AND column_name = 'subject_code'
);
SET @class_subject_code_ddl = IF(
    @class_subject_code_column_exists = 0,
    'ALTER TABLE class_subject ADD COLUMN subject_code VARCHAR(20) NULL AFTER subject_id',
    'SET @class_subject_code_noop = 1'
);
PREPARE class_subject_code_stmt FROM @class_subject_code_ddl;
EXECUTE class_subject_code_stmt;
DEALLOCATE PREPARE class_subject_code_stmt;

SET @class_subject_result_flag_column_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'class_subject'
      AND column_name = 'counts_in_result'
);
SET @class_subject_result_flag_ddl = IF(
    @class_subject_result_flag_column_exists = 0,
    'ALTER TABLE class_subject ADD COLUMN counts_in_result TINYINT(1) NOT NULL DEFAULT 1 AFTER subject_code',
    'SET @class_subject_result_flag_noop = 1'
);
PREPARE class_subject_result_flag_stmt FROM @class_subject_result_flag_ddl;
EXECUTE class_subject_result_flag_stmt;
DEALLOCATE PREPARE class_subject_result_flag_stmt;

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

CREATE TEMPORARY TABLE tmp_workbook_class_aliases (
    class_key VARCHAR(30) NOT NULL,
    class_name VARCHAR(50) NOT NULL,
    PRIMARY KEY (class_key, class_name)
) ENGINE=MEMORY;

INSERT INTO tmp_workbook_class_aliases (class_key, class_name) VALUES
    ('play', 'play'), ('play', 'play group'), ('play', 'playgroup'),
    ('nursery', 'nursery'),
    ('one', 'class one'), ('one', 'class 1'), ('one', 'one'),
    ('two', 'class two'), ('two', 'class 2'), ('two', 'two'),
    ('three', 'class three'), ('three', 'class 3'), ('three', 'three'),
    ('four', 'class four'), ('four', 'class 4'), ('four', 'four'),
    ('five', 'class five'), ('five', 'class 5'), ('five', 'five'),
    ('six', 'class six'), ('six', 'class 6'), ('six', 'six'),
    ('seven', 'class seven'), ('seven', 'class 7'), ('seven', 'seven'),
    ('eight', 'class eight'), ('eight', 'class 8'), ('eight', 'eight'),
    ('nine', 'class nine'), ('nine', 'class 9'), ('nine', 'nine'),
    ('ten', 'class ten'), ('ten', 'class 10'), ('ten', 'ten');

CREATE TEMPORARY TABLE tmp_workbook_class_subjects (
    class_key VARCHAR(30) NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(20) NULL,
    sort_order SMALLINT UNSIGNED NOT NULL,
    assignment_category VARCHAR(30) NOT NULL DEFAULT 'Main Subject',
    counts_in_result TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (class_key, sort_order),
    KEY workbook_subject_name_index (subject_name)
) ENGINE=MEMORY;

INSERT INTO tmp_workbook_class_subjects (class_key, subject_name, subject_code, sort_order) VALUES
    ('play', 'Bangla', '101', 1),
    ('play', 'English', '102', 2),
    ('play', 'Mathematics', '103', 3),
    ('play', 'Religion', '104', 4),
    ('play', 'General Knowledge', '105', 5),
    ('nursery', 'Bangla', '108', 1),
    ('nursery', 'English', '109', 2),
    ('nursery', 'Mathematics', '110', 3),
    ('nursery', 'Religion', '111', 4),
    ('nursery', 'General Knowledge', '112', 5),
    ('one', 'Bangla', '115', 1),
    ('one', 'English', '116', 2),
    ('one', 'Mathematics', '117', 3),
    ('one', 'Religion', '118', 4),
    ('one', 'General Knowledge', '119', 5),
    ('one', 'Bangladesh & Global Studies', '120', 6),
    ('one', 'Viva', '121', 7),
    ('two', 'Bangla 1st', '126', 1),
    ('two', 'Bangla 2nd', '127', 2),
    ('two', 'English 1st', '128', 3),
    ('two', 'English 2nd', '129', 4),
    ('two', 'Mathematics', '130', 5),
    ('two', 'Bangladesh & Global Studies', '131', 6),
    ('two', 'Religion', '132', 7),
    ('two', 'General Knowledge', '133', 8),
    ('three', 'Bangla 1st', '139', 1),
    ('three', 'Bangla 2nd', '140', 2),
    ('three', 'English 1st', '141', 3),
    ('three', 'English 2nd', '142', 4),
    ('three', 'Mathematics', '143', 5),
    ('three', 'Bangladesh & Global Studies', '144', 6),
    ('three', 'Science', '145', 7),
    ('three', 'Religion', '146', 8),
    ('three', 'General Knowledge', '147', 9),
    ('four', 'Bangla 1st', '153', 1),
    ('four', 'Bangla 2nd', '154', 2),
    ('four', 'English 1st', '155', 3),
    ('four', 'English 2nd', '156', 4),
    ('four', 'Mathematics', '157', 5),
    ('four', 'Bangladesh & Global Studies', '158', 6),
    ('four', 'Science', '159', 7),
    ('four', 'Religion', '160', 8),
    ('four', 'General Knowledge', '161', 9),
    ('five', 'Bangla', '167', 1),
    ('five', 'English', '168', 2),
    ('five', 'Mathematics', '169', 3),
    ('five', 'Bangladesh & Global Studies', '170', 4),
    ('five', 'Science', '171', 5),
    ('five', 'Religion', '172', 6),
    ('six', 'Bangla 1st', '173', 1),
    ('six', 'Bangla 2nd', '174', 2),
    ('six', 'English 1st', '175', 3),
    ('six', 'English 2nd', '176', 4),
    ('six', 'Mathematics', '177', 5),
    ('six', 'Bangladesh & Global Studies', '178', 6),
    ('six', 'Science', '179', 7),
    ('six', 'Religion', '180', 8),
    ('six', 'ICT', '181', 9),
    ('seven', 'Bangla 1st', '186', 1),
    ('seven', 'Bangla 2nd', '187', 2),
    ('seven', 'English 1st', '188', 3),
    ('seven', 'English 2nd', '189', 4),
    ('seven', 'Mathematics', '190', 5),
    ('seven', 'Bangladesh & Global Studies', '191', 6),
    ('seven', 'Science', '192', 7),
    ('seven', 'Religion', '193', 8),
    ('seven', 'ICT', '194', 9),
    ('eight', 'Bangla', '199', 1),
    ('eight', 'English', '200', 2),
    ('eight', 'Mathematics', '201', 3),
    ('eight', 'Bangladesh & Global Studies', '202', 4),
    ('eight', 'Science', '203', 5),
    ('eight', 'Religion', '204', 6),
    ('eight', 'ICT', '205', 7),
    ('nine', 'Bangla 1st', NULL, 1),
    ('nine', 'Bangla 2nd', NULL, 2),
    ('nine', 'English 1st', NULL, 3),
    ('nine', 'English 2nd', NULL, 4),
    ('nine', 'Mathematics', NULL, 5),
    ('nine', 'Science', NULL, 6),
    ('nine', 'Religion', NULL, 7),
    ('nine', 'Accounting/Geography', NULL, 8),
    ('nine', 'Finance & Banking/Economics', NULL, 9),
    ('nine', 'Business Internship/History', NULL, 10),
    ('nine', 'ICT', NULL, 11),
    ('ten', 'Bangla 1st', NULL, 1),
    ('ten', 'Bangla 2nd', NULL, 2),
    ('ten', 'English 1st', NULL, 3),
    ('ten', 'English 2nd', NULL, 4),
    ('ten', 'Mathematics', NULL, 5),
    ('ten', 'Science', NULL, 6),
    ('ten', 'Religion', NULL, 7),
    ('ten', 'Accounting/Geography', NULL, 8),
    ('ten', 'Finance & Banking/Economics', NULL, 9),
    ('ten', 'Business Internship/History', NULL, 10),
    ('ten', 'ICT', NULL, 11);

-- Keep assessment codes available in the class-subject catalog, but mark them
-- as non-scoring so they do not change report-card totals or mark entry.
INSERT INTO tmp_workbook_class_subjects
    (class_key, subject_name, subject_code, sort_order, assignment_category, counts_in_result) VALUES
    ('play', 'Art / Drawing', '106', 6, 'Assessment Subject', 0),
    ('play', 'Physical Exercise', '107', 7, 'Assessment Subject', 0),
    ('nursery', 'Art / Drawing', '113', 6, 'Assessment Subject', 0),
    ('nursery', 'Physical Exercise', '114', 7, 'Assessment Subject', 0),
    ('one', 'Art / Drawing', '122', 8, 'Assessment Subject', 0),
    ('one', 'Physical Exercise', '123', 9, 'Assessment Subject', 0),
    ('one', 'Dictation (Bangla)', '124', 10, 'Assessment Subject', 0),
    ('one', 'Dictation (English)', '125', 11, 'Assessment Subject', 0),
    ('two', 'ICT', '134', 9, 'Assessment Subject', 0),
    ('two', 'Art / Drawing', '135', 10, 'Assessment Subject', 0),
    ('two', 'Physical Exercise', '136', 11, 'Assessment Subject', 0),
    ('two', 'Dictation (Bangla)', '137', 12, 'Assessment Subject', 0),
    ('two', 'Dictation (English)', '138', 13, 'Assessment Subject', 0),
    ('three', 'ICT', '148', 10, 'Assessment Subject', 0),
    ('three', 'Art / Drawing', '149', 11, 'Assessment Subject', 0),
    ('three', 'Physical Exercise', '150', 12, 'Assessment Subject', 0),
    ('three', 'Bangla Handwriting & Listening', '151', 13, 'Assessment Subject', 0),
    ('three', 'English Handwriting & Listening', '152', 14, 'Assessment Subject', 0),
    ('four', 'ICT', '162', 10, 'Assessment Subject', 0),
    ('four', 'Art / Drawing', '163', 11, 'Assessment Subject', 0),
    ('four', 'Physical Exercise', '164', 12, 'Assessment Subject', 0),
    ('four', 'Bangla Handwriting & Listening', '165', 13, 'Assessment Subject', 0),
    ('four', 'English Handwriting & Listening', '166', 14, 'Assessment Subject', 0),
    ('six', 'Home Economics', '182', 10, 'Assessment Subject', 0),
    ('six', 'Arts & Crafts', '183', 11, 'Assessment Subject', 0),
    ('six', 'Physical Education & Health', '184', 12, 'Assessment Subject', 0),
    ('six', 'Work & Life Oriented Education', '185', 13, 'Assessment Subject', 0),
    ('six', 'Agriculture Studies', '248', 14, 'Assessment Subject', 0),
    ('seven', 'Home Economics', '195', 10, 'Assessment Subject', 0),
    ('seven', 'Agriculture Studies', '247', 11, 'Assessment Subject', 0),
    ('seven', 'Arts & Crafts', '196', 12, 'Assessment Subject', 0),
    ('seven', 'Physical Education & Health', '197', 13, 'Assessment Subject', 0),
    ('seven', 'Work & Life Oriented Education', '198', 14, 'Assessment Subject', 0),
    ('eight', 'Home Economics', '206', 8, 'Assessment Subject', 0),
    ('eight', 'Agriculture Studies', '246', 9, 'Assessment Subject', 0),
    ('eight', 'Arts & Crafts', '207', 10, 'Assessment Subject', 0),
    ('eight', 'Physical Education & Health', '208', 11, 'Assessment Subject', 0),
    ('eight', 'Work & Life Oriented Education', '209', 12, 'Assessment Subject', 0);

-- Create only missing catalog subjects for the Main Campus. Existing subject
-- records are reused so their IDs, type settings, and other relations remain intact.
INSERT IGNORE INTO subjects (name, code, type, type_id, branch_id)
SELECT DISTINCT
    mapped.subject_name,
    NULL,
    'core',
    subject_type.id,
    class_record.branch_id
FROM tmp_workbook_class_subjects mapped
JOIN tmp_workbook_class_aliases alias_map ON alias_map.class_key = mapped.class_key
JOIN classes class_record ON LOWER(TRIM(class_record.name)) = alias_map.class_name
JOIN branches campus ON campus.id = class_record.branch_id AND campus.is_main = 1
LEFT JOIN subjects existing_subject
  ON existing_subject.branch_id = class_record.branch_id
 AND LOWER(TRIM(existing_subject.name)) = LOWER(TRIM(mapped.subject_name))
LEFT JOIN subject_types subject_type
  ON subject_type.branch_id = class_record.branch_id
 AND LOWER(TRIM(subject_type.name)) = 'core'
WHERE existing_subject.id IS NULL;

-- Add or refresh mappings and class-specific codes. Existing full/pass marks
-- are intentionally preserved; new mappings use the table defaults.
INSERT INTO class_subject
    (class_id, subject_id, subject_code, assignment_category, counts_in_result, full_marks, pass_marks, sort_order, branch_id)
SELECT
    class_record.id,
    subject_record.id,
    mapped.subject_code,
    mapped.assignment_category,
    mapped.counts_in_result,
    100,
    33,
    mapped.sort_order,
    class_record.branch_id
FROM tmp_workbook_class_subjects mapped
JOIN tmp_workbook_class_aliases alias_map ON alias_map.class_key = mapped.class_key
JOIN classes class_record ON LOWER(TRIM(class_record.name)) = alias_map.class_name
JOIN branches campus ON campus.id = class_record.branch_id AND campus.is_main = 1
JOIN subjects subject_record
  ON subject_record.branch_id = class_record.branch_id
 AND LOWER(TRIM(subject_record.name)) = LOWER(TRIM(mapped.subject_name))
ORDER BY class_record.id, mapped.sort_order
ON DUPLICATE KEY UPDATE
    subject_code = COALESCE(VALUES(subject_code), class_subject.subject_code),
    assignment_category = VALUES(assignment_category),
    counts_in_result = VALUES(counts_in_result),
    sort_order = VALUES(sort_order),
    updated_at = CURRENT_TIMESTAMP;

-- Keep class-subject rows aligned with all coded workbook sections by removing
-- old mappings not present in the workbook map.
DELETE existing_mapping
FROM class_subject existing_mapping
JOIN classes class_record
  ON class_record.id = existing_mapping.class_id
 AND class_record.branch_id = existing_mapping.branch_id
JOIN branches campus
  ON campus.id = class_record.branch_id
 AND campus.is_main = 1
JOIN tmp_workbook_class_aliases alias_map
  ON LOWER(TRIM(class_record.name)) = alias_map.class_name
LEFT JOIN subjects existing_subject
  ON existing_subject.id = existing_mapping.subject_id
 AND existing_subject.branch_id = class_record.branch_id
LEFT JOIN tmp_workbook_class_subjects required_mapping
  ON required_mapping.class_key = alias_map.class_key
 AND LOWER(TRIM(required_mapping.subject_name)) = LOWER(TRIM(existing_subject.name))
WHERE required_mapping.subject_name IS NULL;

DROP TEMPORARY TABLE tmp_workbook_class_subjects;
DROP TEMPORARY TABLE tmp_workbook_class_aliases;
