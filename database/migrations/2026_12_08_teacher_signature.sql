-- Add an optional personal signature image to each teacher record.
ALTER TABLE teachers ADD COLUMN teacher_signature VARCHAR(255) NULL AFTER photo;
