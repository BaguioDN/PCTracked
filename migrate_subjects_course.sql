-- Run this on any database where adding subjects for Grade 7–12 fails.
-- Older schemas used CHECK (course IN ('DIT','DHRT','DAET')) on `subjects`.
-- MariaDB 10.4: this MODIFY widens the column and drops that restriction.
ALTER TABLE subjects MODIFY course VARCHAR(50) NOT NULL;

-- ULI7HKBbWDvjHYO
-- pctrackedpct2026